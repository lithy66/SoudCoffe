<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\StockBatch;
use App\Models\StockInventory;
use App\Models\StockTransaction;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\StockTransferItemBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * دورة التحويل: شحن (يخصم من المصدر) ← استلام (يضيف للوجهة) ← قرار في الفرق.
 * أي فرق بين المشحون والمستلم بيفضل ظاهر ومسجّل باسم المستلم، ومحدش يقدر يمسحه
 * غير شخص تالت عنده صلاحية الاعتماد.
 */
class StockTransferService
{
    /**
     * true  = اللي شحن مايقدرش يستلم، واللي شحن أو استلم مايقدرش يقرر في الفرق.
     * خليها false مؤقتاً لو بتجرب لوحدك على حساب واحد.
     */
    public const SEPARATE_DUTIES = true;

    /**
     * المتاح للتحويل من مخزن لخامة: الأقل بين (رصيد المخزن - المحجوز) ومجموع الدفعات الصالحة (غير المنتهية).
     * بيستخدمه فحص الطلب وقت الإنشاء والتعديل (من غير قفل، الشحن بيفحص تاني بقفل).
     */
    public function availableQuantity(int $warehouseId, int $materialId): float
    {
        $inventory = StockInventory::where('warehouse_id', $warehouseId)->where('material_id', $materialId)->first();

        $inventoryAvailable = $inventory ? (float) $inventory->actual_quantity - (float) $inventory->reserved_quantity : 0;

        $batchesSum = (float) StockBatch::where('warehouse_id', $warehouseId)
            ->where('material_id', $materialId)
            ->where('status', StockBatch::STATUS_ACTIVE)
            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', now()->toDateString()))
            ->sum('remaining_quantity');

        return max(round(min($inventoryAvailable, $batchesSum), 3), 0);
    }

    /* ───────────────────────── الشحن ───────────────────────── */

    public function dispatch(StockTransfer $transfer, int $adminId): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $adminId) {
            $transfer = StockTransfer::lockForUpdate()->with('items.material')->findOrFail($transfer->id);

            if (!$transfer->isDispatchable()) {
                throw ValidationException::withMessages(['items' => __('admin/body.status_not_allowed')]);
            }

            foreach ($transfer->items as $item) {
                $need = round((float) $item->requested_quantity, 3);

                // FEFO: الأقرب انتهاء أولاً، والمنتهي مايتشحنش، والدفعات من غير تاريخ في الآخر
                $batches = StockBatch::where('warehouse_id', $transfer->from_warehouse_id)
                    ->where('material_id', $item->material_id)
                    ->where('status', StockBatch::STATUS_ACTIVE)
                    ->where('remaining_quantity', '>', 0)
                    ->where(fn ($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', now()->toDateString()))
                    ->orderByRaw('expiry_date is null')
                    ->orderBy('expiry_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $inventory = StockInventory::where('warehouse_id', $transfer->from_warehouse_id)
                    ->where('material_id', $item->material_id)
                    ->lockForUpdate()
                    ->first();

                $inventoryAvailable = $inventory ? (float) $inventory->actual_quantity - (float) $inventory->reserved_quantity : 0;
                $available          = min(round((float) $batches->sum('remaining_quantity'), 3), $inventoryAvailable);

                if ($available + 0.0005 < $need) {
                    throw ValidationException::withMessages([
                        'items' => __('admin/body.insufficient_stock', [
                            'material'  => $item->material?->name,
                        'available' => $this->plain(max($available, 0)),
                        'needed'    => $this->plain($need),
                    ]),
                    ]);
                }

                $left      = $need;
                $costTotal = 0;

                foreach ($batches as $batch) {
                    if ($left <= 0) {
                        break;
                    }

                    $take = round(min($left, (float) $batch->remaining_quantity), 3);
                    $left = round($left - $take, 3);

                    $batch->remaining_quantity = round((float) $batch->remaining_quantity - $take, 3);
                    if ($batch->remaining_quantity <= 0) {
                        $batch->status = StockBatch::STATUS_CONSUMED;
                    }
                    $batch->save();

                    StockTransferItemBatch::create([
                        'stock_transfer_item_id' => $item->id,
                        'batch_id'               => $batch->id,
                        'quantity'               => $take,
                    ]);

                    StockTransaction::create([
                        'transaction_number' => StockTransaction::generateNumber(),
                        'warehouse_id'       => $transfer->from_warehouse_id,
                        'material_id'        => $item->material_id,
                        'batch_id'           => $batch->id,
                        'transaction_type'   => StockTransaction::TYPE_TRANSFER_OUT,
                        'quantity'           => $take,
                        'direction'          => StockTransaction::DIRECTION_OUT,
                        'unit_cost'          => $batch->unit_cost,
                        'reference_type'     => 'transfer',
                        'reference_id'       => $transfer->id,
                        'from_warehouse_id'  => $transfer->from_warehouse_id,
                        'to_warehouse_id'    => $transfer->to_warehouse_id,
                        'performed_by'       => $adminId,
                    ]);

                    $costTotal += $take * (float) $batch->unit_cost;
                }

                $inventory->actual_quantity = round((float) $inventory->actual_quantity - $need, 3);
                $inventory->total_quantity  = round((float) $inventory->total_quantity - $need, 3);
                $inventory->save();

                $item->update([
                    'dispatched_quantity' => $need,
                    'unit_cost'           => $need > 0 ? round($costTotal / $need, 2) : 0,
                ]);
            }

            $transfer->update([
                'status'        => StockTransfer::STATUS_IN_TRANSIT,
                'dispatched_by' => $adminId,
                'dispatched_at' => now(),
            ]);

            return $transfer;
        });
    }

    /* ──────────────────────── الاستلام ──────────────────────── */

    /**
     * @param array $lines [ item_id => ['received_quantity'=>, 'variance_reason'=>, 'variance_notes'=>] ]
     */
    public function receive(StockTransfer $transfer, array $lines, int $adminId): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $lines, $adminId) {
            $transfer = StockTransfer::lockForUpdate()->with('items.batches.batch')->findOrFail($transfer->id);

            if (!$transfer->isReceivable()) {
                throw ValidationException::withMessages(['items' => __('admin/body.not_in_transit')]);
            }

            if (self::SEPARATE_DUTIES && $transfer->dispatched_by === $adminId) {
                throw ValidationException::withMessages(['items' => __('admin/body.receiver_same_as_dispatcher')]);
            }

            foreach ($transfer->items as $item) {
                $key        = "items.{$item->id}";
                $line       = $lines[$item->id] ?? [];
                $dispatched = round((float) $item->dispatched_quantity, 3);

                if (!isset($line['received_quantity']) || $line['received_quantity'] === '') {
                    throw ValidationException::withMessages(["$key.received_quantity" => __('messages.required')]);
                }

                $received = round((float) $line['received_quantity'], 3);

                if ($received < 0) {
                    throw ValidationException::withMessages(["$key.received_quantity" => __('messages.numeric')]);
                }
                if ($received > $dispatched) {
                    throw ValidationException::withMessages([
                        "$key.received_quantity" => __('admin/body.received_exceeds', ['max' => $this->plain($dispatched)]),
                    ]);
                }

                $short  = $received < $dispatched;
                $reason = $line['variance_reason'] ?? null;
                $notes  = trim((string) ($line['variance_notes'] ?? ''));

                // أي نقص لازم يتفسّر: سبب + توضيح، وإلا ما يتسجلش الاستلام
                if ($short) {
                    if (!in_array($reason, StockTransferItem::VARIANCE_REASONS, true)) {
                        throw ValidationException::withMessages(["$key.variance_reason" => __('admin/body.reason_required')]);
                    }
                    if (mb_strlen($notes) < 5) {
                        throw ValidationException::withMessages(["$key.variance_notes" => __('admin/body.notes_required')]);
                    }
                }

                // توزيع المستلم على دفعات البند بترتيب FEFO (النقص بيقع على الأبعد صلاحية)
                $left = $received;
                $ibs  = $item->batches->sortBy(fn ($ib) => [$ib->batch->expiry_date === null ? 1 : 0, (string) $ib->batch->expiry_date, $ib->id])->values();

                foreach ($ibs as $ib) {
                    $take = round(min($left, (float) $ib->quantity), 3);
                    $left = round($left - $take, 3);
                    $lost = round((float) $ib->quantity - $take, 3);

                    $ib->received_quantity = $take;
                    $ib->save();

                    // الوجهة بتستلم المشحون بالكامل على الورق (وارد)، وأي نقص بيتسجل
                    // فوراً كحركة هالك بسببه وتوضيحه، فالفرق يظهر في الحركات والرصيد.
                    $destBatch = $this->addToDestination($transfer, $item, $ib->batch, (float) $ib->quantity, $adminId);

                    if ($lost > 0) {
                        $this->writeOffAtDestination(
                            $transfer, $item, $destBatch, $lost, $adminId,
                            __('admin/body.variance_reasons.' . $reason) . ': ' . $notes
                        );
                    }
                }

                $item->update([
                    'received_quantity' => $received,
                    'variance_reason'   => $short ? $reason : null,
                    'variance_notes'    => $short ? $notes : null,
                    'variance_status'   => $short ? StockTransferItem::VARIANCE_PENDING : StockTransferItem::VARIANCE_NONE,
                ]);
            }

            $transfer->update([
                'status'      => StockTransfer::STATUS_RECEIVED,
                'received_by' => $adminId,
                'received_at' => now(),
            ]);

            return $transfer->load('items');
        });
    }

    /* ────────────────────── قرار في الفرق ────────────────────── */

    public function resolveVariance(StockTransferItem $item, string $decision, int $adminId): StockTransferItem
    {
        return DB::transaction(function () use ($item, $decision, $adminId) {
            if (!in_array($decision, [
                StockTransferItem::VARIANCE_ACCEPTED_LOSS,
                StockTransferItem::VARIANCE_RETURNED_TO_SOURCE,
                StockTransferItem::VARIANCE_CHARGED_TO_RECEIVER,
            ], true)) {
                throw ValidationException::withMessages(['decision' => __('messages.not value')]);
            }

            // القرار للأدمن فقط (حتى لو اتنادت الدالة من مكان تاني)
            if (!Admin::find($adminId)?->hasRole('admin', 'admin')) {
                throw ValidationException::withMessages(['decision' => __('messages.no approve')]);
            }

            $item     = StockTransferItem::lockForUpdate()->with(['batches.batch', 'transfer'])->findOrFail($item->id);
            $transfer = $item->transfer;

            if ($item->variance_status !== StockTransferItem::VARIANCE_PENDING) {
                throw ValidationException::withMessages(['decision' => __('admin/body.variance_already_resolved')]);
            }

            if (self::SEPARATE_DUTIES && in_array($adminId, [$transfer->dispatched_by, $transfer->received_by], true)) {
                throw ValidationException::withMessages(['decision' => __('admin/body.resolver_conflict')]);
            }

            if ($decision === StockTransferItem::VARIANCE_RETURNED_TO_SOURCE) {
                // الفرق يرجع لدفعاته الأصلية في المصدر
                foreach ($item->batches as $ib) {
                    $back = $ib->variance_quantity;
                    if ($back <= 0) {
                        continue;
                    }

                    $batch = StockBatch::lockForUpdate()->findOrFail($ib->batch_id);
                    $batch->remaining_quantity = round((float) $batch->remaining_quantity + $back, 3);
                    $batch->status             = StockBatch::STATUS_ACTIVE;
                    $batch->save();

                    StockTransaction::create([
                        'transaction_number' => StockTransaction::generateNumber(),
                        'warehouse_id'       => $transfer->from_warehouse_id,
                        'material_id'        => $item->material_id,
                        'batch_id'           => $batch->id,
                        'transaction_type'   => StockTransaction::TYPE_RETURN,
                        'quantity'           => $back,
                        'direction'          => StockTransaction::DIRECTION_IN,
                        'unit_cost'          => $batch->unit_cost,
                        'reference_type'     => 'transfer',
                        'reference_id'       => $transfer->id,
                        'from_warehouse_id'  => $transfer->to_warehouse_id,
                        'to_warehouse_id'    => $transfer->from_warehouse_id,
                        'notes'              => $item->variance_notes,
                        'performed_by'       => $adminId,
                        'approved_by'        => $adminId,
                    ]);

                    $inventory = StockInventory::where('warehouse_id', $transfer->from_warehouse_id)
                        ->where('material_id', $item->material_id)
                        ->lockForUpdate()
                        ->first();

                    if ($inventory) {
                        $inventory->actual_quantity = round((float) $inventory->actual_quantity + $back, 3);
                        $inventory->total_quantity  = round((float) $inventory->total_quantity + $back, 3);
                        $inventory->save();
                    }
                }
            }
            // accepted_loss / charged_to_receiver: مفيش حركة جديدة، الهالك اتسجل وقت الاستلام،
            // والقرار بيتسجل في البند (charged_to_receiver = الفرق على حساب المستلم، واسمه في received_by).
            // returned_to_source: الكمية بترجع المصدر (فوق)، ورصيد الوجهة صح أصلاً
            // لأن الهالك اللي اتسجل عندها خصم نفس الكمية. القرار واسم اللي أخده ووقته مسجلين في البند.

            $item->update([
                'variance_status'      => $decision,
                'variance_resolved_by' => $adminId,
                'variance_resolved_at' => now(),
            ]);

            return $item;
        });
    }

    /* ─────────────────────── مساعدات داخلية ─────────────────────── */

    /** إضافة كمية مستلمة للوجهة: دفعة بنفس الصلاحية + حركة وارد + رصيد بمتوسط مرجّح
     * @param StockTransfer $transfer
     * @param StockTransferItem $item
     * @param StockBatch $source
     * @param float $qty
     * @param int $adminId
     * @return StockBatch
     */
    private function addToDestination(StockTransfer $transfer, StockTransferItem $item, StockBatch $source, float $qty, int $adminId): StockBatch
    {
        $number = $source->batch_number;

        $find = fn (string $n) => StockBatch::where('warehouse_id', $transfer->to_warehouse_id)
            ->where('material_id', $item->material_id)
            ->where('batch_number', $n)
            ->lockForUpdate()
            ->first();

        $dest = $find($number);

        // نفس رقم الدفعة بصلاحية مختلفة؟ ما نخلطهمش
        if ($dest && (string) $dest->expiry_date?->toDateString() !== (string) $source->expiry_date?->toDateString()) {
        $number = $source->batch_number . '-T' . $transfer->id;
        $dest   = $find($number);
    }

        if ($dest) {
            $dest->initial_quantity   = round((float) $dest->initial_quantity + $qty, 3);
            $dest->remaining_quantity = round((float) $dest->remaining_quantity + $qty, 3);
            $dest->status             = StockBatch::STATUS_ACTIVE;
            $dest->save();
        } else {
            $dest = StockBatch::create([
                'warehouse_id'       => $transfer->to_warehouse_id,
                'material_id'        => $item->material_id,
                'batch_number'       => $number,
                'supplier_id'        => $source->supplier_id,
                'received_date'      => now()->toDateString(),
                'expiry_date'        => $source->expiry_date?->toDateString(),
                'initial_quantity'   => $qty,
                'remaining_quantity' => $qty,
                'unit_cost'          => $source->unit_cost,
                'status'             => StockBatch::STATUS_ACTIVE,
            ]);
        }

        StockTransaction::create([
            'transaction_number' => StockTransaction::generateNumber(),
            'warehouse_id'       => $transfer->to_warehouse_id,
            'material_id'        => $item->material_id,
            'batch_id'           => $dest->id,
            'transaction_type'   => StockTransaction::TYPE_TRANSFER_IN,
            'quantity'           => $qty,
            'direction'          => StockTransaction::DIRECTION_IN,
            'unit_cost'          => $source->unit_cost,
            'reference_type'     => 'transfer',
            'reference_id'       => $transfer->id,
            'from_warehouse_id'  => $transfer->from_warehouse_id,
            'to_warehouse_id'    => $transfer->to_warehouse_id,
            'performed_by'       => $adminId,
        ]);

        $inventory = StockInventory::where('warehouse_id', $transfer->to_warehouse_id)
                ->where('material_id', $item->material_id)
                ->lockForUpdate()
                ->first() ?? new StockInventory([
                'warehouse_id'      => $transfer->to_warehouse_id,
                'material_id'       => $item->material_id,
                'total_quantity'    => 0,
                'actual_quantity'   => 0,
                'reserved_quantity' => 0,
                'average_cost'      => 0,
            ]);

        $oldQty = (float) $inventory->actual_quantity;
        $newQty = $oldQty + $qty;
        $cost   = (float) $source->unit_cost;

        $inventory->average_cost     = $newQty > 0 ? round(($oldQty * (float) $inventory->average_cost + $qty * $cost) / $newQty, 4) : $cost;
        $inventory->actual_quantity  = round($newQty, 3);
        $inventory->total_quantity   = round((float) $inventory->total_quantity + $qty, 3);
        $inventory->last_received_at = now();
        $inventory->save();

        return $dest;
    }

    /** نقص وقت الاستلام: حركة هالك على دفعة الوجهة + خصم من رصيدها
     * @param StockTransfer $transfer
     * @param StockTransferItem $item
     * @param StockBatch $destBatch
     * @param float $qty
     * @param int $adminId
     * @param string $notes
     */
    private function writeOffAtDestination(StockTransfer $transfer, StockTransferItem $item, StockBatch $destBatch, float $qty, int $adminId, string $notes): void
    {
        $destBatch->remaining_quantity = round((float) $destBatch->remaining_quantity - $qty, 3);
        if ($destBatch->remaining_quantity <= 0) {
            $destBatch->status = StockBatch::STATUS_CONSUMED;
        }
        $destBatch->save();

        StockTransaction::create([
            'transaction_number' => StockTransaction::generateNumber(),
            'warehouse_id'       => $transfer->to_warehouse_id,
            'material_id'        => $item->material_id,
            'batch_id'           => $destBatch->id,
            'transaction_type'   => StockTransaction::TYPE_WASTAGE,
            'quantity'           => $qty,
            'direction'          => StockTransaction::DIRECTION_OUT,
            'unit_cost'          => $destBatch->unit_cost,
            'reference_type'     => 'transfer',
            'reference_id'       => $transfer->id,
            'from_warehouse_id'  => $transfer->from_warehouse_id,
            'to_warehouse_id'    => $transfer->to_warehouse_id,
            'notes'              => $notes,
            'performed_by'       => $adminId,
        ]);

        $inventory = StockInventory::where('warehouse_id', $transfer->to_warehouse_id)
            ->where('material_id', $item->material_id)
            ->lockForUpdate()
            ->firstOrFail();

        $inventory->actual_quantity = round((float) $inventory->actual_quantity - $qty, 3);
        $inventory->total_quantity  = round((float) $inventory->total_quantity - $qty, 3);
        $inventory->save();
    }

    private function plain(float $number): string
    {
        return rtrim(rtrim(number_format($number, 3, '.', ''), '0'), '.');
    }
}

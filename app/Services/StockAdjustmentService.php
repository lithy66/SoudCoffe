<?php

namespace App\Services;

use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockBatch;
use App\Models\StockInventory;
use App\Models\StockTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * تنفيذ التسوية بعد اعتمادها. ده الوحيد اللي بيغيّر المخزون.
 *
 * كل بند بيعدّل 3 حاجات معاً (أو ولا حاجة لو حصل خطأ، لأن كله جوه transaction):
 *   1) الدفعة (stock_batches)        → الكمية المتبقية فيها
 *   2) الرصيد (stock_inventories)     → إجمالي الخامة في المخزن
 *   3) الدفتر (stock_transactions)    → حركة ثابتة بتفسّر ليه الرقم اتغير
 */
class StockAdjustmentService
{
    public function apply(StockAdjustment $adjustment, int $adminId): StockAdjustment
    {
        return DB::transaction(function () use ($adjustment, $adminId) {
            // قفل التسوية: لو اتنين داسوا "تنفيذ" في نفس اللحظة، واحد بس يكمل
            $adjustment = StockAdjustment::lockForUpdate()->with('items.material')->findOrFail($adjustment->id);

            if ($adjustment->status !== StockAdjustment::STATUS_APPROVED) {
                throw ValidationException::withMessages(['status' => __('admin/body.status_not_allowed')]);
            }

            // التالف والمنتهي بيتسجلوا "هالك"، والجرد والتصحيح "تسوية"
            $transactionType = in_array($adjustment->type, StockAdjustment::DECREASE_ONLY_TYPES, true)
                ? StockTransaction::TYPE_WASTAGE
                : StockTransaction::TYPE_ADJUSTMENT;

            $notes = __('admin/body.adjustment_types.' . $adjustment->type) . ': ' . $adjustment->notes;

            foreach ($adjustment->items->values() as $index => $item) {
                if ($item->direction === StockAdjustmentItem::DIRECTION_DECREASE) {
                    $this->decrease($adjustment, $item, $transactionType, $notes, $adminId);
                } else {
                    $this->increase($adjustment, $item, $index + 1, $notes, $adminId);
                }
            }

            $adjustment->update([
                'status'     => StockAdjustment::STATUS_APPLIED,
                'applied_by' => $adminId,
                'applied_at' => now(),
            ]);

            return $adjustment;
        });
    }

    /** نقص: بيخصم من الدفعة المختارة ومن الرصيد
     * @param StockAdjustment $adjustment
     * @param StockAdjustmentItem $item
     * @param string $type
     * @param string $notes
     * @param int $adminId
     * @throws ValidationException
     */
    private function decrease(StockAdjustment $adjustment, StockAdjustmentItem $item, string $type, string $notes, int $adminId): void
    {
        $qty = round((float) $item->quantity, 3);

        // قفل الدفعة ونقرأها من جديد: الكمية ممكن تكون اتغيرت من وقت التسجيل
        $batch = StockBatch::lockForUpdate()->find($item->batch_id);

        if (!$batch
            || (int) $batch->warehouse_id !== (int) $adjustment->warehouse_id
            || (int) $batch->material_id !== (int) $item->material_id
            || !in_array($batch->status, ['active', 'expired'], true)
            || (float) $batch->remaining_quantity + 0.0005 < $qty) {
            throw ValidationException::withMessages([
                'status' => __('admin/body.adj_apply_batch_short', [
                    'material' => $item->material?->name,
                'batch'    => $batch?->batch_number,
                    'max'      => $this->plain($batch ? (float) $batch->remaining_quantity : 0),
                ]),
            ]);
        }

        $inventory = StockInventory::where('warehouse_id', $adjustment->warehouse_id)
            ->where('material_id', $item->material_id)
            ->lockForUpdate()
            ->first();

        if (!$inventory || (float) $inventory->actual_quantity + 0.0005 < $qty) {
            throw ValidationException::withMessages([
                'status' => __('admin/body.adj_apply_inventory_short', ['material' => $item->material?->name]),
            ]);
        }

        // 1) الدفعة
        $batch->remaining_quantity = round((float) $batch->remaining_quantity - $qty, 3);
        if ($batch->remaining_quantity <= 0) {
            $batch->status = StockBatch::STATUS_CONSUMED;
        }
        $batch->save();

        // 2) الرصيد
        $inventory->actual_quantity = round((float) $inventory->actual_quantity - $qty, 3);
        $inventory->total_quantity  = round((float) $inventory->total_quantity - $qty, 3);
        $inventory->save();

        // 3) الدفتر
        $this->ledger($adjustment, $item, $batch, $type, StockTransaction::DIRECTION_OUT, $qty, (float) $batch->unit_cost, $notes, $adminId);

        $item->update(['unit_cost' => round((float) $batch->unit_cost, 2)]);
    }

    /** زيادة: بتعمل دفعة جديدة بتكلفة حالية وصلاحية محسوبة من النهاردة، وبتزوّد الرصيد
     * @param StockAdjustment $adjustment
     * @param StockAdjustmentItem $item
     * @param int $n
     * @param string $notes
     * @param int $adminId
     */
    private function increase(StockAdjustment $adjustment, StockAdjustmentItem $item, int $n, string $notes, int $adminId): void
    {
        $qty      = round((float) $item->quantity, 3);
        $material = $item->material;

        $inventory = StockInventory::where('warehouse_id', $adjustment->warehouse_id)
                ->where('material_id', $item->material_id)
                ->lockForUpdate()
                ->first() ?? new StockInventory([
                'warehouse_id'      => $adjustment->warehouse_id,
                'material_id'       => $item->material_id,
                'total_quantity'    => 0,
                'actual_quantity'   => 0,
                'reserved_quantity' => 0,
                'average_cost'      => 0,
            ]);

        // التكلفة: متوسط تكلفة الرصيد الحالي، ولو مفيش فسعر الخامة
        $cost = (float) $inventory->average_cost > 0
            ? (float) $inventory->average_cost
            : (float) ($material?->cost_price ?? 0);

        // الصلاحية: النهاردة (وقت الوصول) + مدة صلاحية الخامة، للخامات القابلة للتلف بس
        $expiry = ($material?->is_perishable && $material?->shelf_life_days)
            ? now()->addDays((int) $material->shelf_life_days)->toDateString()
            : null;

        // 1) دفعة جديدة برقم تلقائي: ADJ-2026-00001-<الخامة>-<رقم البند>
        $batch = StockBatch::create([
            'warehouse_id'       => $adjustment->warehouse_id,
            'material_id'        => $item->material_id,
            'batch_number'       => $adjustment->adjustment_number . '-' . $item->material_id . '-' . $n,
            'supplier_id'        => null,
            'received_date'      => now()->toDateString(),
            'expiry_date'        => $expiry,
            'initial_quantity'   => $qty,
            'remaining_quantity' => $qty,
            'unit_cost'          => $cost,
            'status'             => StockBatch::STATUS_ACTIVE,
        ]);

        // 2) الرصيد بمتوسط مرجّح للتكلفة
        $oldQty = (float) $inventory->actual_quantity;
        $newQty = $oldQty + $qty;

        $inventory->average_cost    = $newQty > 0 ? round(($oldQty * (float) $inventory->average_cost + $qty * $cost) / $newQty, 4) : $cost;
        $inventory->actual_quantity = round($newQty, 3);
        $inventory->total_quantity  = round((float) $inventory->total_quantity + $qty, 3);
        $inventory->save();

        // 3) الدفتر
        $this->ledger($adjustment, $item, $batch, StockTransaction::TYPE_ADJUSTMENT, StockTransaction::DIRECTION_IN, $qty, $cost, $notes, $adminId);

        $item->update([
            'batch_id'    => $batch->id,
            'unit_cost'   => round($cost, 2),
            'expiry_date' => $expiry,
        ]);
    }

    private function ledger(StockAdjustment $adjustment, StockAdjustmentItem $item, StockBatch $batch, string $type, string $direction, float $qty, float $cost, string $notes, int $adminId): void
    {
        StockTransaction::create([
            'transaction_number' => StockTransaction::generateNumber(),
            'warehouse_id'       => $adjustment->warehouse_id,
            'material_id'        => $item->material_id,
            'batch_id'           => $batch->id,
            'transaction_type'   => $type,
            'quantity'           => $qty,
            'direction'          => $direction,
            'unit_cost'          => $cost,
            'reference_type'     => 'adjustment',
            'reference_id'       => $adjustment->id,
            'notes'              => $notes,
            'performed_by'       => $adminId,
            'approved_by'        => $adjustment->approved_by,
        ]);
    }

    private function plain(float $number): string
    {
        return rtrim(rtrim(number_format($number, 3, '.', ''), '0'), '.') ?: '0';
    }
}

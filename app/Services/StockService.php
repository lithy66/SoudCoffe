<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use App\Models\StockBatch;
use App\Models\StockInventory;
use App\Models\StockTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * المكان الوحيد اللي بيغيّر أرصدة المخزن.
 * كل عملية بتكتب 3 حاجات مع بعض في transaction واحدة:
 *   دفعة (stock_batches) + حركة (stock_transactions) + رصيد (stock_inventories)
 */
class StockService
{
    /**
     * استلام أمر شراء (كامل أو جزئي).
     *
     * @param array $lines  [ purchase_order_item_id => ['quantity'=>, 'batch_number'=>, 'expiry_date'=>] ]
     */
    public function receivePurchaseOrder(PurchaseOrder $purchaseOrder, array $lines, Carbon $receivedDate, int $adminId): PurchaseOrder
    {
        return DB::transaction(function () use ($purchaseOrder, $lines, $receivedDate, $adminId) {
            // نقفل صف الأمر عشان استلامين في نفس اللحظة ما يتداخلوش
            $po = PurchaseOrder::lockForUpdate()->with('items.material')->findOrFail($purchaseOrder->id);

            if (!$po->isReceivable()) {
                throw ValidationException::withMessages(['items' => __('admin/receive.not_receivable')]);
            }

            $receivedAny = false;

            foreach ($po->items as $item) {
                $line = $lines[$item->id] ?? [];
                $qty  = round((float) ($line['quantity'] ?? 0), 3);

                if ($qty <= 0) {
                    continue;
                }

                $key       = "items.{$item->id}";
                $remaining = round((float) $item->ordered_quantity - (float) $item->received_quantity, 3);

                if ($qty > $remaining) {
                    throw ValidationException::withMessages([
                        "$key.quantity" => __('admin/receive.qty_exceeds', ['max' => $this->plain($remaining)]),
                    ]);
                }

                // الصلاحية: مطلوبة للخامة القابلة للتلف، ولازم تكون بعد تاريخ الاستلام
                $expiry = !empty($line['expiry_date']) ? Carbon::parse($line['expiry_date']) : null;

                if ($item->material?->is_perishable && !$expiry) {
                    throw ValidationException::withMessages(["$key.expiry_date" => __('admin/receive.expiry_required')]);
                }
                if ($expiry && $expiry->lt($receivedDate->copy()->startOfDay())) {
                    throw ValidationException::withMessages(["$key.expiry_date" => __('admin/receive.expiry_before_received')]);
                }

                $batchNumber = trim((string) ($line['batch_number'] ?? '')) ?: $this->nextBatchNumber($po, $item->material_id);

                $batchExists = StockBatch::where('warehouse_id', $po->warehouse_id)
                    ->where('material_id', $item->material_id)
                    ->where('batch_number', $batchNumber)
                    ->exists();

                if ($batchExists) {
                    throw ValidationException::withMessages(["$key.batch_number" => __('admin/receive.batch_exists')]);
                }

                $cost = (float) $item->unit_cost;

                // 1) الدفعة
                $batch = StockBatch::create([
                    'warehouse_id'       => $po->warehouse_id,
                    'material_id'        => $item->material_id,
                    'batch_number'       => $batchNumber,
                    'supplier_id'        => $po->supplier_id,
                    'received_date'      => $receivedDate->toDateString(),
                    'expiry_date'        => $expiry?->toDateString(),
                    'initial_quantity'   => $qty,
                    'remaining_quantity' => $qty,
                    'unit_cost'          => $cost,
                    'status'             => StockBatch::STATUS_ACTIVE,
                ]);

                // 2) الحركة
                StockTransaction::create([
                    'transaction_number' => StockTransaction::generateNumber(),
                    'warehouse_id'       => $po->warehouse_id,
                    'material_id'        => $item->material_id,
                    'batch_id'           => $batch->id,
                    'transaction_type'   => StockTransaction::TYPE_PURCHASE_IN,
                    'quantity'           => $qty,
                    'direction'          => StockTransaction::DIRECTION_IN,
                    'unit_cost'          => $cost,
                    'reference_type'     => 'purchase_order',
                    'reference_id'       => $po->id,
                    'performed_by'       => $adminId,
                ]);

                // 3) الرصيد + متوسط التكلفة المرجّح
                $inventory = StockInventory::where('warehouse_id', $po->warehouse_id)
                        ->where('material_id', $item->material_id)
                        ->lockForUpdate()
                        ->first() ?? new StockInventory([
                        'warehouse_id'      => $po->warehouse_id,
                        'material_id'       => $item->material_id,
                        'total_quantity'    => 0,
                        'actual_quantity'   => 0,
                        'reserved_quantity' => 0,
                        'average_cost'      => 0,
                    ]);

                $oldQty = (float) $inventory->actual_quantity;
                $oldAvg = (float) $inventory->average_cost;
                $newQty = $oldQty + $qty;

                $inventory->average_cost     = $newQty > 0 ? round(($oldQty * $oldAvg + $qty * $cost) / $newQty, 4) : $cost;
                $inventory->actual_quantity  = round($newQty, 3);
                $inventory->total_quantity   = round((float) $inventory->total_quantity + $qty, 3);
                $inventory->last_received_at = now();
                $inventory->save();

                // 4) المستلم في بند الأمر
                $item->received_quantity = round((float) $item->received_quantity + $qty, 3);
                $item->save();

                $receivedAny = true;
            }

            if (!$receivedAny) {
                throw ValidationException::withMessages(['items' => __('admin/receive.nothing_to_receive')]);
            }

            // حالة الأمر: مستلم بالكامل ولا جزئي
            $fully = $po->items->every(
                fn ($item) => round((float) $item->received_quantity - (float) $item->ordered_quantity, 3) >= 0
            );

            $po->status        = $fully ? PurchaseOrder::STATUS_RECEIVED : PurchaseOrder::STATUS_PARTIALLY_RECEIVED;
            $po->received_date = $fully ? $receivedDate->toDateString() : $po->received_date;
            $po->save();

            return $po;
        });
    }

    /** رقم دفعة تلقائي: رقم الأمر - رقم الخامة - تسلسل (PO-2026-00001-12-1) */
    private function nextBatchNumber(PurchaseOrder $po, int $materialId): string
    {
        $base = $po->po_number . '-' . $materialId;
        $next = StockBatch::where('batch_number', 'like', $base . '-%')->count() + 1;

        return $base . '-' . $next;
    }

    private function plain(float $number): string
    {
        return rtrim(rtrim(number_format($number, 3, '.', ''), '0'), '.');
    }
}

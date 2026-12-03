<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class StockTransaction extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_PURCHASE_IN     = 'purchase_in';
    public const TYPE_TRANSFER_OUT    = 'transfer_out';
    public const TYPE_TRANSFER_IN     = 'transfer_in';
    public const TYPE_ADJUSTMENT      = 'adjustment';
    public const TYPE_RETURN          = 'return';
    public const TYPE_WASTAGE         = 'wastage';
    public const TYPE_OPENING_BALANCE = 'opening_balance';

    public const TYPES = [
        self::TYPE_PURCHASE_IN, self::TYPE_TRANSFER_OUT, self::TYPE_TRANSFER_IN,
        self::TYPE_ADJUSTMENT, self::TYPE_RETURN, self::TYPE_WASTAGE, self::TYPE_OPENING_BALANCE,
    ];

    public const DIRECTION_IN  = 'in';
    public const DIRECTION_OUT = 'out';

    protected $fillable = [
        'transaction_number', 'warehouse_id', 'material_id', 'batch_id',
        'transaction_type', 'quantity', 'direction', 'unit_cost',
        'reference_type', 'reference_id', 'from_warehouse_id', 'to_warehouse_id',
        'notes', 'performed_by', 'approved_by',
    ];

    protected $casts = [
        'quantity'   => 'decimal:3',
        'unit_cost'  => 'decimal:4',
        'created_at' => 'datetime',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function material()
    {
        return $this->belongsTo(Material::class);
    }

    public function batch()
    {
        return $this->belongsTo(StockBatch::class, 'batch_id');
    }

    public function fromWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function performer()
    {
        return $this->belongsTo(Admin::class, 'performed_by');
    }

    public function approver()
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    public function getTotalCostAttribute(): float
    {
        return round((float) $this->quantity * (float) $this->unit_cost, 2);
    }

    public function getSignedQuantityAttribute(): float
    {
        $quantity = (float) $this->quantity;

        return $this->direction === self::DIRECTION_OUT ? -$quantity : $quantity;
    }

    public static function generateNumber(): string
    {
        $year = now()->year;
        $last = static::where('transaction_number', 'like', "STX-$year-%")
            ->orderByDesc('id')
            ->value('transaction_number');

        $next = $last ? ((int) substr($last, -5)) + 1 : 1;

        return sprintf('STX-%d-%05d', $year, $next);
    }

    public function scopeForWarehouse($query, $warehouseId)
    {
        return $query->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId));
    }

    public function scopeOfType($query, $type)
    {
        return $query->when($type, fn ($q) => $q->where('transaction_type', $type));
    }
}

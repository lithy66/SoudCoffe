<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockBatch extends Model
{
    public const STATUS_ACTIVE   = 'active';
    public const STATUS_CONSUMED = 'consumed';
    public const STATUS_EXPIRED  = 'expired';
    public const STATUS_RETURNED = 'returned';

    /** الدفعة اللي هتنتهي خلال كام يوم تتعلّم "قربت تنتهي" */
    public const EXPIRING_SOON_DAYS = 30;

    protected $fillable = [
        'warehouse_id', 'material_id', 'batch_number', 'supplier_id',
        'received_date', 'expiry_date',
        'initial_quantity', 'remaining_quantity', 'unit_cost', 'status',
    ];

    protected $casts = [
        'received_date'      => 'date',
        'expiry_date'        => 'date',
        'initial_quantity'   => 'decimal:3',
        'remaining_quantity' => 'decimal:3',
        'unit_cost'          => 'decimal:4',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function material()
    {
        return $this->belongsTo(Material::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function getTotalCostAttribute(): float
    {
        return round((float) $this->initial_quantity * (float) $this->unit_cost, 2);
    }

    public function getDaysToExpiryAttribute(): ?int
    {
        if (!$this->expiry_date) {
            return null;
        }

        return (int) today()->diffInDays($this->expiry_date, false);
    }

    public function getDisplayStatusAttribute(): string
    {
        if ($this->status === self::STATUS_ACTIVE && $this->days_to_expiry !== null && $this->days_to_expiry < 0) {
            return self::STATUS_EXPIRED;
        }

        return $this->status;
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        return $this->display_status === self::STATUS_ACTIVE
            && $this->days_to_expiry !== null
            && $this->days_to_expiry <= self::EXPIRING_SOON_DAYS;
    }

    public function scopeForWarehouse($query, $warehouseId)
    {
        return $query->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId));
    }
}

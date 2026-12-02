<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockInventory extends Model
{
    use HasFactory;

    public const LEVEL_OUT  = 'out';
    public const LEVEL_LOW  = 'low';
    public const LEVEL_REORDER  = 'order';
    public const LEVEL_OK  = 'ok';

    protected $fillable = [
        'warehouse_id', 'material_id',
        'total_quantity', 'actual_quantity', 'reserved_quantity',
        'average_cost', 'last_received_at', 'last_issued_at',
    ];

    protected $casts = [
        'total_quantity'    => 'decimal:3',
        'actual_quantity'   => 'decimal:3',
        'reserved_quantity' => 'decimal:3',
        'average_cost'      => 'decimal:4',
        'last_received_at'  => 'datetime',
        'last_issued_at'    => 'datetime',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function material()
    {
        return $this->belongsTo(Material::class);
    }

    public function getAvailableQuantityAttribute(): Float
    {
        return round((float) $this->actual_quantity - (float) $this->reserved_quantity, 3);
    }

    public function getTotalCostValueAttribute(): float
    {
        return round((float) $this->actual_quantity * (float) $this->average_cost, 2);
    }

    public function getStockLevelAttribute(): string
    {
        $actual   = (float) $this->actual_quantity;
        $material = $this->material;

        if ($actual <= 0) {
            return self::LEVEL_OUT;
        }
        if ($material && $actual <= (float) $material->min_stock_level) {
            return self::LEVEL_LOW;
        }
        if ($material && $actual <= (float) $material->reorder_level) {
            return self::LEVEL_REORDER;
        }

        return self::LEVEL_OK;
    }

    public function scopeForWarehouse($query, $warehouseId)
    {
        return $query->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId));
    }
}

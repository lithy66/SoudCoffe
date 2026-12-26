<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockAdjustmentItem extends Model
{
    public const DIRECTION_INCREASE = 'increase';
    public const DIRECTION_DECREASE = 'decrease';

    protected $fillable = [
        'stock_adjustment_id', 'material_id', 'direction', 'batch_id',
        'quantity', 'unit_cost', 'expiry_date',
    ];

    protected $casts = [
        'quantity'    => 'decimal:3',
        'unit_cost'   => 'decimal:2',
        'expiry_date' => 'date',
    ];
}

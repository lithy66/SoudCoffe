<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockTransferItemBatch extends Model
{
    protected $fillable = ['stock_transfer_item_id', 'batch_id', 'quantity', 'received_quantity'];

    protected $casts = [
        'quantity'          => 'decimal:3',
        'received_quantity' => 'decimal:3',
    ];

    public function item()
    {
        return $this->belongsTo(StockTransferItem::class, 'stock_transfer_item_id');
    }

    public function batch()
    {
        return $this->belongsTo(StockBatch::class, 'batch_id');
    }

    public function getVarianceQuantityAttribute()
    {
        return round((float) $this->quantity - (float) $this->received_quantity, 3);
    }
}

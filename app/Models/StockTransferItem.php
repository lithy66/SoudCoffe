<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockTransferItem extends Model
{
    public const VARIANCE_NONE               = 'none';
    public const VARIANCE_PENDING            = 'pending';
    public const VARIANCE_ACCEPTED_LOSS      = 'accepted_loss';
    public const VARIANCE_RETURNED_TO_SOURCE = 'returned_to_source';
    public const VARIANCE_CHARGED_TO_RECEIVER = 'charged_to_receiver';

    public const VARIANCE_REASONS = ['damaged', 'lost_in_transit', 'sender_shortage', 'counting_error', 'other'];

    protected $fillable = [
        'stock_transfer_id', 'material_id',
        'requested_quantity', 'dispatched_quantity', 'received_quantity', 'unit_cost',
        'variance_reason', 'variance_notes', 'variance_status',
        'variance_resolved_by', 'variance_resolved_at', 'notes',
    ];

    protected $casts = [
        'requested_quantity'   => 'decimal:3',
        'dispatched_quantity'  => 'decimal:3',
        'received_quantity'    => 'decimal:3',
        'unit_cost'            => 'decimal:2',
        'variance_resolved_at' => 'datetime',
    ];

    public function transfer()
    {
        return $this->belongsTo(StockTransfer::class, 'stock_transfer_id');
    }

    public function material()
    {
        return $this->belongsTo(Material::class);
    }

    public function batches()
    {
        return $this->hasMany(StockTransferItemBatch::class);
    }

    public function resolver()
    {
        return $this->belongsTo(Admin::class, 'variance_resolved_by');
    }

    public function getVarianceQuantityAttribute(): float
    {
        return round((float) $this->dispatched_quantity - (float) $this->received_quantity, 3);
    }
}

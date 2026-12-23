<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockTransfer extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING    = 'pending';
    public const STATUS_APPROVED   = 'approved';
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_RECEIVED   = 'received';
    public const STATUS_CANCELLED  = 'cancelled';

    protected $fillable = [
        'transfer_number', 'from_warehouse_id', 'to_warehouse_id', 'to_branch_id', 'status',
        'requested_by', 'approved_by', 'approved_at',
        'dispatched_by', 'dispatched_at', 'received_by', 'received_at', 'notes',
    ];

    protected $casts = [
        'approved_at'   => 'datetime',
        'dispatched_at' => 'datetime',
        'received_at'   => 'datetime',
    ];

    public function fromWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function toBranch()
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function requester()
    {
        return $this->belongsTo(Admin::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    public function dispatcher()
    {
        return $this->belongsTo(Admin::class, 'dispatched_by');
    }

    public function receiver()
    {
        return $this->belongsTo(Admin::class, 'received_by');
    }

    public function items()
    {
        return $this->hasMany(StockTransferItem::class);
    }

    public function isEditable(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isDispatchable(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isReceivable(): bool
    {
        return $this->status === self::STATUS_IN_TRANSIT;
    }

    public function hasOpenVariance(): bool
    {
        return $this->items->contains(fn ($item) => $item->variance_status === StockTransferItem::VARIANCE_PENDING);
    }


    public static function generateNumber(): string
    {
        $year = now()->year;
        $last = static::withTrashed()
            ->where('transfer_number', 'like', "TRF-$year-%")
            ->orderByDesc('id')
            ->value('transfer_number');

        $next = $last ? ((int) substr($last, -5)) + 1 : 1;

        return sprintf('TRF-%d-%05d', $year, $next);
    }
}

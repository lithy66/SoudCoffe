<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use phpDocumentor\Reflection\Types\Boolean;

class StockAdjustment extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING   = 'pending';
    public const STATUS_APPROVED  = 'approved';
    public const STATUS_APPLIED   = 'applied';
    public const STATUS_CANCELLED = 'cancelled';

    public const TYPE_COUNT      = 'count';
    public const TYPE_DAMAGE     = 'damage';
    public const TYPE_EXPIRY     = 'expiry';
    public const TYPE_CORRECTION = 'correction';

    public const TYPES = [self::TYPE_COUNT, self::TYPE_DAMAGE, self::TYPE_EXPIRY, self::TYPE_CORRECTION];

    public const DECREASE_ONLY_TYPES = [self::TYPE_DAMAGE, self::TYPE_EXPIRY];

    protected $fillable = [
        'adjustment_number', 'warehouse_id', 'type', 'status',
        'requested_by', 'approved_by', 'approved_at', 'applied_by', 'applied_at', 'notes',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'applied_at'  => 'datetime',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function requester()
    {
        return $this->belongsTo(Admin::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    public function applier()
    {
        return $this->belongsTo(Admin::class, 'applied_by');
    }

    public function items()
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }

    public function isEditable(): bool
    {
        return  $this->status === self::STATUS_PENDING;
    }

    public static function generateNumber()
    {
        $year = now()->year;
        $last = static::withTrashed()
            ->where('adjustment_number', 'like', "ADJ-$year-%")
            ->orderByDesc('id')
            ->value('adjustment_number');

        $next = $last ? ((int) substr($last, -5)) + 1 : 1;

        return sprintf('ADJ-%d-%05d', $year, $next);
    }
}

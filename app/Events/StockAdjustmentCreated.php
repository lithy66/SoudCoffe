<?php


namespace App\Events;

use App\Models\StockAdjustment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StockAdjustmentCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public StockAdjustment $stockAdjustment)
    {
    }
}

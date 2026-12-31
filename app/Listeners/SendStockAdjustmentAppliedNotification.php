<?php

namespace App\Listeners;

use App\Events\StockAdjustmentApplied;
use App\Models\Admin;
use App\Services\NotificationService;

class SendStockAdjustmentAppliedNotification
{
    public function handle(StockAdjustmentApplied $event): void
    {
        $adjustment = $event->stockAdjustment;

        // اللي سجلها واللي اعتمدها يعرفوا إنها اتنفذت (ما عدا المنفّذ نفسه)
        $recipients = Admin::whereIn('id', array_filter([$adjustment->requested_by, $adjustment->approved_by]))
            ->get()
            ->reject(fn ($admin) => $admin->id === $adjustment->applied_by);

        if ($recipients->isEmpty()) {
            return;
        }

        NotificationService::send(
            recipients: $recipients,
            type: 'stock_adjustment_applied',
            titleKey: 'notifications.stock-adjustment-applied-title',
            bodyKey: 'notifications.stock-adjustment-applied-body',
            bodyParams: [
        'adjustment_number' => $adjustment->adjustment_number,
        'applier'           => $adjustment->applier?->name,
            ],
            url: route('admin.stockAdjustment.show', $adjustment->id),
        );
    }
}

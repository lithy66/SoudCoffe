<?php


namespace App\Listeners;


use App\Events\StockAdjustmentCreated;
use App\Models\Admin;
use App\Services\NotificationService;

class SendStockAdjustmentCreatedNotification
{
    public function handle(StockAdjustmentCreated $event): void
    {
        $adjustment = $event->stockAdjustment;

        // كل من عنده صلاحية اعتماد التسوية، ما عدا اللي سجلها
        $approvers = Admin::permission('approve-adjustment')
            ->get()
            ->reject(fn ($admin) => $admin->id === $adjustment->requested_by);

        if ($approvers->isEmpty()) {
            return;
        }

        NotificationService::send(
            recipients: $approvers,
            type: 'stock_adjustment_created',
            titleKey: 'notifications.stock-adjustment-created-title',
            bodyKey: 'notifications.stock-adjustment-created-body',
            bodyParams: [
        'adjustment_number' => $adjustment->adjustment_number,
        'requester'         => $adjustment->requester?->name,
            ],
            url: route('admin.stockAdjustment.show', $adjustment->id),
        );
    }
}

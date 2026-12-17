<?php


namespace App\Listeners;


use App\Events\StockTransferCreated;
use App\Models\Admin;
use App\Services\NotificationService;

class SendStockTransferCreatedNotification
{
    public function handle(StockTransferCreated $event): void
    {
        $transfer = $event->stockTransfer;

        $approvers = Admin::permission('approve-transfer')->get()
            ->reject(fn ($admin) => $admin->id === $transfer->requested_by);

        if($approvers->isEmpty()){
            return ;
        }
        NotificationService::send(
            recipients: $approvers,
            type: 'stock_transfer_created',
            titleKey: 'notifications.stock-transfer-created-title',
            bodyKey: 'notifications.stock-transfer-created-body',
            bodyParams: [
        'transfer_number' => $transfer->transfer_number,
        'requester'       => $transfer->requester?->name,
            ],
            url: route('admin.stockTransfer'),
        );
    }
}

<?php

namespace App\Listeners;

use App\Events\StockTransferDispatched;
use App\Models\Admin;
use App\Services\NotificationService;

class SendStockTransferDispatchedNotification
{
    public function handle(StockTransferDispatched $event)
    {
        $transfer = $event->stockTransfer;

        // اللي عنده صلاحية الاستلام (create-transfer) ما عدا اللي شحن
        $recipients = Admin::permission('create-transfer')
            ->get()
            ->reject(fn ($admin) => $admin->id === $transfer->dispatched_by);

        if ($recipients->isEmpty()) {
            return;
        }

        NotificationService::send(
            recipients: $recipients,
            type: 'stock_transfer_dispatched',
            titleKey: 'notifications.stock-transfer-dispatched-title',
            bodyKey: 'notifications.stock-transfer-dispatched-body',
            bodyParams: [
        'transfer_number' => $transfer->transfer_number,
        'dispatcher'      => $transfer->dispatcher?->name,
            ],
            url: route('admin.stockTransfer.show', $transfer->id),
        );
    }
}

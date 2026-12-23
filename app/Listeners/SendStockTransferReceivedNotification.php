<?php

namespace App\Listeners;

use App\Events\StockTransferReceived;
use App\Models\Admin;
use App\Models\StockTransferItem;
use App\Services\NotificationService;

class SendStockTransferReceivedNotification
{
    public function handle(StockTransferReceived $event): void
    {
        $transfer = $event->stockTransfer->loadMissing('items');
        $url      = route('admin.stockTransfer.show', $transfer->id);

        $params = [
            'transfer_number' => $transfer->transfer_number,
            'receiver'        => $transfer->receiver?->name,
        ];


        $parties = Admin::whereIn('id', array_filter([$transfer->requested_by, $transfer->dispatched_by]))
            ->get()
            ->reject(fn ($admin) => $admin->id === $transfer->received_by);

        if ($parties->isNotEmpty()) {
            NotificationService::send(
                recipients: $parties,
                type: 'stock_transfer_received',
                titleKey: 'notifications.stock-transfer-received-title',
                bodyKey: 'notifications.stock-transfer-received-body',
                bodyParams: $params,
                url: $url,
            );
        }

        // 2) لو فيه فرق: المعتمدين لازم يعرفوا عشان ياخدوا قرار
        $hasVariance = $transfer->items->contains(
            fn ($item) => $item->variance_status === StockTransferItem::VARIANCE_PENDING
        );

        if (!$hasVariance) {
            return;
        }

        $approvers = Admin::role('admin', 'admin')
            ->get()
            ->reject(fn ($admin) => $admin->id === $transfer->received_by);

        if ($approvers->isNotEmpty()) {
            NotificationService::send(
                recipients: $approvers,
                type: 'stock_transfer_variance',
                titleKey: 'notifications.stock-transfer-variance-title',
                bodyKey: 'notifications.stock-transfer-variance-body',
                bodyParams: $params,
                url: $url,
            );
        }
    }
}

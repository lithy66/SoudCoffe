<?php

namespace App\Listeners;

use App\Events\PurchaseOrderReceived;
use App\Models\Admin;
use App\Models\PurchaseOrder;
use App\Services\NotificationService;

class SendPurchaseOrderReceivedNotification
{
    public function handle(PurchaseOrderReceived $event): void
    {
        $purchaseOrder = $event->purchaseOrder;

        // لمنشئ الأمر، إلا لو هو نفسه اللي استلم
        if ($purchaseOrder->created_by === $event->receivedBy) {
            return;
        }

        $creator = Admin::find($purchaseOrder->created_by);

        if (!$creator) {
            return;
        }

        // بنخزن مفتاح ترجمة مختلف حسب الحالة، عشان النص يتترجم وقت العرض
        $bodyKey = $purchaseOrder->status === PurchaseOrder::STATUS_RECEIVED
            ? 'notifications.purchase-order-received-body'
            : 'notifications.purchase-order-partially-received-body';

        NotificationService::send(
            recipients: $creator,
            type: 'purchase_order_received',
            titleKey: 'notifications.purchase-order-received-title',
            bodyKey: $bodyKey,
            bodyParams: ['po_number' => $purchaseOrder->po_number],
            url: route('admin.purchaseOrder'),
        );
    }
}

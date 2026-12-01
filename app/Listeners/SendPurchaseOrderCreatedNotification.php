<?php

namespace App\Listeners;

use App\Events\PurchaseOrderCreated;
use App\Models\Admin;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use function Monolog\Handler\rotate;

class SendPurchaseOrderCreatedNotification
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     * @param PurchaseOrderCreated $event
     */
    public function handle(PurchaseOrderCreated $event): void
    {
        $purchaseOrder = $event->purchaseOrder;

        $approvers = Admin::permission('approve-purchase-order')->get()
            ->reject(fn ($admin) => $admin->id === $purchaseOrder->created_by);

        if ($approvers->isEmpty()){
            return;
        }

        NotificationService::send(
            recipients: $approvers,
            type: 'purchase_order_created',
            titleKey: 'notifications.purchase-order-created-title',
            bodyKey: 'notifications.purchase-order-created-body',
            bodyParams: [
        'po_number' => $purchaseOrder->po_number,
        'creator'   => $purchaseOrder->creator?->name,
            ],
            url: route('admin.purchaseOrder'),
        );

    }
}

<?php

namespace App\Providers;

use App\Events\AdminRoleAssigned;
use App\Events\PurchaseOrderCreated;
use App\Events\PurchaseOrderReceived;
use App\Events\RolePermissionsUpdated;
use App\Events\StockAdjustmentApplied;
use App\Events\StockAdjustmentCreated;
use App\Events\StockTransferCreated;
use App\Events\StockTransferDispatched;
use App\Events\StockTransferReceived;
use App\Listeners\SendPurchaseOrderCreatedNotification;
use App\Listeners\SendPurchaseOrderReceivedNotification;
use App\Listeners\SendRoleAssignedNotification;
use App\Listeners\SendRolePermissionsUpdatedNotification;
use App\Listeners\SendStockAdjustmentAppliedNotification;
use App\Listeners\SendStockAdjustmentCreatedNotification;
use App\Listeners\SendStockTransferCreatedNotification;
use App\Listeners\SendStockTransferDispatchedNotification;
use App\Listeners\SendStockTransferReceivedNotification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        AdminRoleAssigned::class => [
            SendRoleAssignedNotification::class,
        ],

        RolePermissionsUpdated::class => [
            SendRolePermissionsUpdatedNotification::class,
        ],

        PurchaseOrderCreated::class => [
          SendPurchaseOrderCreatedNotification::class,
        ],

        PurchaseOrderReceived::class => [
            SendPurchaseOrderReceivedNotification::class,
        ],

        StockTransferCreated::class => [
            SendStockTransferCreatedNotification::class,
        ],

        StockTransferDispatched::class => [
          SendStockTransferDispatchedNotification::class
        ],

        StockTransferReceived::class => [
          SendStockTransferReceivedNotification::class
        ],

        StockAdjustmentCreated::class => [
            SendStockAdjustmentCreatedNotification::class
        ],

        StockAdjustmentApplied::class => [
            SendStockAdjustmentAppliedNotification::class
        ]
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}

<?php

namespace App\Observers;

use App\Http\Resources\v1\OutletResource;
use App\Models\Outlet;
use App\Enums\PaymentTypeCategoryEnum;
use App\Enums\RoleEnum;
use App\Models\PaymentType;
use App\Services\DataChangeEventService;
use App\Traits\DispatchesDataChangeEvents;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class OutletObserver
{
    public function creating(Outlet $outlet): void
    {
        if (auth()->check() && !auth()->user()->isAdmin()) {
            $outlet->company_id = auth()->user()->staff->company_id;
        }
    }

    public function updated(Outlet $outlet): void
    {
        // Manually broadcast ReceiptSetting to Pusher when Outlet changes
        // This ensures POS devices get the latest receipt settings
        if ($outlet->receiptSetting) {
            app(DataChangeEventService::class)->dispatchDataChangeEvent(
                $outlet->receiptSetting,
                'updated'
            );
        }
    }
    /**
     * Handle the Outlet "created" event.
     */
    public function created(Outlet $outlet): void
    {
        if (auth()->check() && !auth()->user()->isAdmin()) {
            // Attach outlet to current staff
            $outlet->staffs()->attach(auth()->user()->staff);

            $paymentType = PaymentType::create([
                'name' => 'Cash',
                'payment_type_category' => PaymentTypeCategoryEnum::Cash()->value,
                'auto_rounding' => true
            ]);

            // Attach default payment type
            $outlet->paymentTypes()->attach(
                $paymentType
            );

            // Create page 1
            $outlet->pages()->create([
                'page_name' => 'Page 1',
                'outlet_id' => $outlet->id,
            ]);
        }
    }

    /**
     * Handle the Outlet "deleting" event.
     * Delete all related relationships before the outlet is deleted.
     */
    public function deleting(Outlet $outlet): void
    {
        // Delete receipt settings
        $outlet->receiptSetting()?->delete();

        // Delete order options
        $outlet->orderOptions()->withoutGlobalScopes()->delete();

        // Delete predefined orders
        $outlet->predefinedOrders()->withoutGlobalScopes()->delete();

        // Delete receipts
        $outlet->receipts()->withoutGlobalScopes()->delete();

        // Delete sales
        $outlet->sales()->withoutGlobalScopes()->delete();

        // Delete pages (which will cascade delete page items)
        $outlet->pages()->withoutGlobalScopes()->delete();

        // Delete POS devices (also deletes their shifts)
        foreach ($outlet->posDevices()->withoutGlobalScopes()->get() as $posDevice) {
            $posDevice->delete();
        }

        // Delete shifts that belong only to outlet (not to a specific POS device)
        $outlet->shifts()->withoutGlobalScopes()->whereNull('pos_device_id')->delete();

        // Delete timecards
        $outlet->timecards()->withoutGlobalScopes()->delete();

        // // Delete customers
        // $outlet->customers()->withoutGlobalScopes()->delete();

        // Delete printer settings
        $outlet->printerSettings()->withoutGlobalScopes()->delete();

        // Delete receipt settings
        $outlet->receiptSettings()->withoutGlobalScopes()->delete();

        // Detach many-to-many relationships
        $outlet->items()->detach();
        $outlet->inventories()->detach();
        $outlet->suppliers()->detach();
        $outlet->staffs()->detach();
        $outlet->modifiers()->detach();
        $outlet->variants()->detach();
        $outlet->paymentTypes()->detach();
        $outlet->taxes()->detach();
        $outlet->discounts()->detach();
    }
}

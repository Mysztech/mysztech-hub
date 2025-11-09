<?php

namespace App\Observers;

use App\Http\Resources\v1\OutletResource;
use App\Models\Outlet;
use App\Enums\PaymentTypeCategoryEnum;
use App\Enums\RoleEnum;
use App\Models\PaymentType;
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
}

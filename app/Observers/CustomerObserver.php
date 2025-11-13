<?php

namespace App\Observers;

use App\Enums\RoleEnum;
use App\Http\Resources\v1\CustomerResource;
use App\Models\Customer;
use App\Traits\DispatchesDataChangeEvents;

class CustomerObserver
{
    public function creating(Customer $customer): void
    {
        if (auth()->check() && !auth()->user()->isAdmin()) {
            $customer->company_id = auth()->user()->staff->company_id;
        }
    }

    /**
     * Handle the Customer "deleting" event.
     * Delete all related relationships before the customer is deleted.
     */
    // public function deleting(Customer $customer): void
    // {
    //     // Delete all receipts for this customer
    //     $customer->receipts()->delete();
    // }
}

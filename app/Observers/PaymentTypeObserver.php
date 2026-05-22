<?php

namespace App\Observers;

use App\Models\PaymentType;

class PaymentTypeObserver
{
    /**
     * Handle the PaymentType "deleting" event.
     * Delete all related pivot records before the payment type is deleted.
     */
    public function deleting(PaymentType $paymentType): void
    {
        // Detach many-to-many relationships
        $paymentType->outlets()->detach();
    }
}

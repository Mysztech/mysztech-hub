<?php

namespace App\Observers;

use App\Models\Discount;

class DiscountObserver
{
    public function deleting(Discount $discount): void
    {
        $discount->outlets()->detach();
        $discount->categories()->detach();
        $discount->items()->detach();
        $discount->saleItems()->detach();
    }
}

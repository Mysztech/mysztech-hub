<?php

namespace App\Observers;

use App\Models\Sale;
use App\Services\KitchenTicketService;
use Illuminate\Support\Facades\DB;

class KitchenSaleObserver
{
    public function saved(Sale $sale): void
    {
        DB::afterCommit(fn () => app(KitchenTicketService::class)->syncSale($sale));
    }

    public function deleted(Sale $sale): void
    {
        DB::afterCommit(fn () => app(KitchenTicketService::class)->cancelForSale($sale));
    }
}

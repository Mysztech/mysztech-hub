<?php

namespace App\Observers;

use App\Models\SaleItem;
use App\Services\KitchenTicketService;
use Illuminate\Support\Facades\DB;

class KitchenSaleItemObserver
{
    public function saved(SaleItem $item): void
    {
        $this->syncSale($item);
    }

    public function deleted(SaleItem $item): void
    {
        $this->syncSale($item);
    }

    private function syncSale(SaleItem $item): void
    {
        $sale = $item->sale()->withoutGlobalScopes()->first();
        if ($sale) {
            DB::afterCommit(fn () => app(KitchenTicketService::class)->syncSale($sale));
        }
    }
}

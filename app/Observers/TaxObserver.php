<?php

namespace App\Observers;

use App\Models\Tax;
use App\Models\ItemTax;
use App\Models\CategoryTax;
use App\Models\OutletTax;
use App\Models\OrderOptionTax;
use App\Models\SaleItemTax;

class TaxObserver
{
    /**
     * Handle the Tax "deleting" event.
     * Delete all related pivot records before the tax is deleted.
     */
    public function deleting(Tax $tax): void
    {
        // Delete all related pivot records
        ItemTax::where('tax_id', $tax->id)->delete();
        CategoryTax::where('tax_id', $tax->id)->delete();
        OutletTax::where('tax_id', $tax->id)->delete();
        OrderOptionTax::where('tax_id', $tax->id)->delete();
        SaleItemTax::where('tax_id', $tax->id)->delete();
    }
}

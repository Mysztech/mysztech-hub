<?php

namespace App\Traits;

use App\Models\Outlet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

trait HasOutletsThroughRelation
{
    /**
     * Get the outlets associated with the related model.
     *
     * This is implemented as a dynamic property accessor that returns a collection
     * when accessed as a property ($model->outlets) and returns a query builder
     * when accessed as a method ($model->outlets()).
     *
     * @return Collection|Builder
     */
    public function outlets()
    {
        $query = Outlet::withoutGlobalScopes();

        // Determine which relationship to use based on available foreign keys
        if (property_exists($this, 'discount_id') && $this->discount_id) {
            $query->whereHas('discounts', function ($query) {
                $query->withoutGlobalScopes()
                    ->where('discounts.id', $this->discount_id);
            });
        } elseif (property_exists($this, 'tax_id') && $this->tax_id) {
            $query->whereHas('taxes', function ($query) {
                $query->withoutGlobalScopes()
                    ->where('taxes.id', $this->tax_id);
            });
        } elseif (property_exists($this, 'item_id') && $this->item_id) {
            $query->whereHas('items', function ($query) {
                $query->withoutGlobalScopes()
                    ->where('items.id', $this->item_id);
            });
        } elseif (property_exists($this, 'modifier_id') && $this->modifier_id) {
            $query->whereHas('modifiers', function ($query) {
                $query->withoutGlobalScopes()
                    ->where('modifiers.id', $this->modifier_id);
            });
        } elseif (property_exists($this, 'page_id') && $this->page_id) {
            $query->whereHas('pages', function ($query) {
                $query->withoutGlobalScopes()
                    ->where('pages.id', $this->page_id);
            });
        } elseif (property_exists($this, 'variant_id') && $this->variant_id) {
            $query->whereHas('variants', function ($query) {
                $query->withoutGlobalScopes()
                    ->where('variants.id', $this->variant_id);
            });
        }

        // If this method is called dynamically as a property, return the collection
        if (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2)[1]['function'] === '__get') {
            return $query->get();
        }

        // Otherwise return the query builder for further chaining
        return $query;
    }
}

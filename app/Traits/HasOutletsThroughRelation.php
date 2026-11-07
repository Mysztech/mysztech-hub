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
        $attributes = $this->getAttributes();

        // Determine which relationship to use based on available foreign keys
        if ($discountId = $attributes['discount_id'] ?? null) {
            $query->whereHas('discounts', function ($query) use ($discountId) {
                $query->withoutGlobalScopes()
                    ->where('discounts.id', $discountId);
            });
        } elseif ($taxId = $attributes['tax_id'] ?? null) {
            $query->whereHas('taxes', function ($query) use ($taxId) {
                $query->withoutGlobalScopes()
                    ->where('taxes.id', $taxId);
            });
        } elseif ($itemId = $attributes['item_id'] ?? null) {
            $query->whereHas('items', function ($query) use ($itemId) {
                $query->withoutGlobalScopes()
                    ->where('items.id', $itemId);
            });
        } elseif ($modifierId = $attributes['modifier_id'] ?? null) {
            $query->whereHas('modifiers', function ($query) use ($modifierId) {
                $query->withoutGlobalScopes()
                    ->where('modifiers.id', $modifierId);
            });
        } elseif ($pageId = $attributes['page_id'] ?? null) {
            $query->whereHas('pages', function ($query) use ($pageId) {
                $query->withoutGlobalScopes()
                    ->where('pages.id', $pageId);
            });
        } elseif ($variantId = $attributes['variant_id'] ?? null) {
            $query->whereHas('variants', function ($query) use ($variantId) {
                $query->withoutGlobalScopes()
                    ->where('variants.id', $variantId);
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

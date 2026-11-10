<?php

namespace App\Observers;

use App\Models\Item;
use App\Models\ItemPackagingSet;
use App\Models\ItemPackagingSetItem;
use Illuminate\Validation\ValidationException;

class ItemObserver
{
    // Handle deleting items
    public function deleting(Item $item): void
    {
        if (ItemPackagingSetItem::query()
            ->where('unit_item_id', $item->id)
            ->whereHas('packagingSet.item', fn ($query) => $query->where('packaging_enabled', true))
            ->exists()) {
            throw ValidationException::withMessages([
                'item' => 'This item is offered in an active combo. Remove it from the combo first.',
            ]);
        }

        $item->packagingSets()->with('choices')->get()->each(function (ItemPackagingSet $set): void {
            $set->choices->each->delete();
            $set->delete();
        });
        ItemPackagingSetItem::where('unit_item_id', $item->id)->get()->each->delete();
        $item->outlets()->detach();
        $item->taxes()->detach();
        $item->modifiers()->detach();
        $item->discounts()->detach();
        $item->pageItem()->delete();
        $item->itemRepresentation?->delete();
    }

    /**
     * Handle the Item "deleted" event.
     */
    public function deleted(Item $item): void
    {
        // if (auth()->check() && !auth()->user()->isAdmin()) {
        //     // Delete all page items
        //     $item->pageItems()->delete();
        // }
    }
}

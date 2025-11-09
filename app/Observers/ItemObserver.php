<?php

namespace App\Observers;

use App\Enums\RoleEnum;
use App\Http\Resources\v1\ItemResource;
use App\Models\Item;
use App\Traits\DispatchesDataChangeEvents;

class ItemObserver
{

    // Handle deleting items
    public function deleting(Item $item): void
    {
        // Check if the user is authenticated before proceeding with deletion
        if (auth()->check() && !auth()->user()->isAdmin()) {

            $item->outlets()->detach();
            $item->taxes()->detach();
            $item->modifiers()->detach();
            $item->discounts()->detach();
            $item->pageItem()->delete();
            $item->itemRepresentation->delete();
        }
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

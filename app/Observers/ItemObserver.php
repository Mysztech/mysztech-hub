<?php

namespace App\Observers;

use App\Enums\RoleEnum;
use App\Http\Resources\v1\ItemResource;
use App\Models\Item;
use App\Traits\DispatchesDataChangeEvents;
use Illuminate\Validation\ValidationException;

class ItemObserver
{

    // Handle deleting items
    public function deleting(Item $item): void
    {
        if ($item->usedInPackaging()->where('packaging_enabled', true)->exists()) {
            throw ValidationException::withMessages([
                'item' => 'This item is used in Unit & Packaging. Remove it from the packaging first.',
            ]);
        }

        $item->packagingUnits()->detach();
        $item->usedInPackaging()->detachWithoutKeeping();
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

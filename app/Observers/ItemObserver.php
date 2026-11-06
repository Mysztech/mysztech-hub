<?php

namespace App\Observers;

use App\Models\Item;
use App\Models\ModifierOption;
use Illuminate\Validation\ValidationException;

class ItemObserver
{
    // Handle deleting items
    public function deleting(Item $item): void
    {
        if (ModifierOption::query()->where('item_id', $item->getKey())->exists()) {
            throw ValidationException::withMessages([
                'item' => 'This item is used in a combo set. Remove it from the modifier option first.',
            ]);
        }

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

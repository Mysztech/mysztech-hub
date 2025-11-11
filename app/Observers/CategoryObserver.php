<?php

namespace App\Observers;

use App\Models\Category;
use App\Enums\RoleEnum;

class CategoryObserver
{
    /**
     * Handle the Category "creating" event.
     */
    public function creating(Category $category): void
    {
        if (auth()->check() && !auth()->user()->isAdmin()) {
            $category->company_id = auth()->user()->staff->company_id;
        }
    }

    /**
     * Handle the Category "deleting" event.
     * Delete all related relationships before the category is deleted.
     */
    public function deleting(Category $category): void
    {
        // Delete all items in this category
        $category->items()->delete();

    //     // // // Delete page items related to this category
    //     // // $category->pageItems()->delete();

    //     // // Delete sale items related to this category
    //     // $category->saleItems()->delete();

    //     // // Delete receipt items related to this category
    //     // $category->receiptItems()->delete();

        // Detach many-to-many relationships
        $category->discounts()->detach();
        $category->modifiers()->detach();
        $category->taxes()->detach();
    }
}

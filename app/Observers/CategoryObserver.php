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
}

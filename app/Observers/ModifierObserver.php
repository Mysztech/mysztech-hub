<?php

namespace App\Observers;

use App\Models\Modifier;

class ModifierObserver
{
    public function deleting(Modifier $modifier): void
    {
        $modifier->modifierOptions()->delete();

        $modifier->items()->detach();
        $modifier->outlets()->detach();
        $modifier->categories()->detach();
    }
}

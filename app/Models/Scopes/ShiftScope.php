<?php

namespace App\Models\Scopes;

use App\Enums\RoleEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class ShiftScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        // Check if from api
        if (request()->is('api/*')) {
            if (auth()->check()) {
                // Get the staff record for the authenticated user
                $staff = auth()->user()->staff()->withoutGlobalScopes()->first();

                if ($staff) {
                    $builder->where('shift_id', $staff->current_shift_id);
                }
            }
        }
    }
}

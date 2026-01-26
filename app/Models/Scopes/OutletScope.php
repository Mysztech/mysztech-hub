<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class OutletScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (auth()->check() && auth()->user()) {
            // Get the staff record for the authenticated user
            $staff = auth()->user()->staff()->withoutGlobalScopes()->first();

            // Check if the model has a outlet relationship
            if (method_exists($model, 'outlet')) {
                // is belongsTo Outlet
                // Check if from api using guard
                if (auth()->guard('web')->check()) {
                    $builder->whereIn('outlet_id', $staff?->outlets()->pluck('outlets.id')->toArray() ?? []);
                } elseif (auth()->guard('api')->check()) {
                    // Use outlet-id from header
                    $outletIdFromHeader = request()->header('outlet-id');

                    if ($outletIdFromHeader) {
                        $builder->where('outlet_id', $outletIdFromHeader);
                    }
                }
            } else {
                if (auth()->guard('web')->check()) {
                    // dd('here');
                    // dd($staff?->outlets()->pluck('outlets.id')->toArray());
                    $builder->whereHas('outlets', function ($q) use ($staff) {
                        $q->whereIn('outlets.id', $staff?->outlets()->pluck('outlets.id')->toArray() ?? []);
                    });
                } elseif (auth()->guard('api')->check()) {
                    // Use outlet-id from header
                    $outletIdFromHeader = request()->header('outlet-id');

                    if ($outletIdFromHeader) {
                        $builder->whereHas('outlets', function ($q) use ($outletIdFromHeader) {
                            $q->where('outlets.id', $outletIdFromHeader);
                        });
                    }
                }
            }
        }
    }
}

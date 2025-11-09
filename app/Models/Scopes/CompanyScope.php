<?php

namespace App\Models\Scopes;

use App\Enums\RoleEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class CompanyScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (auth()->check() && !auth()->user()->isAdmin()) {
            // Get the authenticated user
            $user = auth()->user();

            // Get the staff record and check if it exists
            $staff = $user->staff()->withoutGlobalScopes()->first();

            if ($staff && $staff->company_id) {
                // Check if the model has a company relationship
                if (method_exists($model, 'company')) {
                    // Filter by company_id from the staff's company relationship
                    $builder->where('company_id', $staff->company_id);
                }
                // Check if the model has a companies relationship (many-to-many)
                else if (method_exists($model, 'companies')) {
                    // Filter by company_id through the companies relationship
                    $builder->whereHas('companies', function ($query) use ($staff) {
                        $query->where('companies.id', $staff->company_id);
                    });
                }
                // Check if the model has an outlet relationship (e.g., PosDevice)
                else if (method_exists($model, 'outlet')) {
                    // Filter by company_id through the outlet relationship
                    $builder->whereHas('outlet', function ($query) use ($staff) {
                        $query->where('company_id', $staff->company_id);
                    });
                }
                // Default fallback if no relationship methods exist but has company_id column
                else {
                    // Filter by company_id from the staff's company relationship
                    $builder->where('company_id', $staff->company_id);
                }
            }
        }
    }
}

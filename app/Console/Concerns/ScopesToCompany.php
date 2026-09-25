<?php

namespace App\Console\Concerns;

use App\Models\Outlet;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Optional `--company=` filter for cleanup commands.
 *
 * The command must declare `{--company= : Limit to a single company ID}` in its
 * signature. Without the option nothing is filtered, so scheduled global runs
 * behave as before. With it, only that company's outlets are touched; an unknown
 * company matches no outlets, so it cleans nothing rather than everything.
 */
trait ScopesToCompany
{
    protected function companyId(): ?string
    {
        $company = $this->option('company');

        return $company === null || $company === '' ? null : (string) $company;
    }

    /**
     * IDs of the selected company's outlets, or null when no company was given.
     *
     * @return array<int, string>|null
     */
    protected function companyOutletIds(): ?array
    {
        $companyId = $this->companyId();

        if ($companyId === null) {
            return null;
        }

        // Global scopes are skipped so an authenticated caller's outlet
        // assignments can't shrink the company's outlet list.
        return Outlet::query()
            ->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->pluck('id')
            ->all();
    }

    /**
     * Restrict a query to the given outlets. A null list leaves it untouched.
     *
     * @param  array<int, string>|null  $outletIds
     */
    protected function limitToOutlets(EloquentBuilder|QueryBuilder $query, ?array $outletIds, string $column = 'outlet_id'): EloquentBuilder|QueryBuilder
    {
        if ($outletIds !== null) {
            $query->whereIn($column, $outletIds);
        }

        return $query;
    }
}

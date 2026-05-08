<?php

namespace App\Models\Scopes;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class AdminCompanyScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     * This scope restricts companies to those registered by the current admin,
     * unless the admin has the global_access permission.
     */
    public function apply(Builder $builder, Model $model): void
    {
        // Only apply in admin panel context
        if (!$this->isAdminPanel()) {
            return;
        }

        $user = auth()->user();

        if (!$user) {
            return;
        }

        // Skip if user has global_access permission
        if ($user->hasDirectPermission('global_access')) {
            return;
        }

        // Filter companies by registered_by
        $builder->where('registered_by', $user->id);
    }

    /**
     * Check if we're in the admin panel context.
     */
    protected function isAdminPanel(): bool
    {
        // Check if Filament panel is admin
        if (class_exists(Filament::class) && Filament::getCurrentPanel()) {
            return Filament::getCurrentPanel()->getId() === 'admin';
        }

        // Fallback to request path check
        return request()->is('admin/*');
    }
}

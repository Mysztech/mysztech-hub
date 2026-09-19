<?php

namespace App\Filament\Admin\Pages;

use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

/**
 * Test and debugging tools (broadcasting, queue, email, environment) that
 * act on the live environment. Super admins only.
 */
class DeveloperTools extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 99;

    protected static ?string $slug = 'developer-tools';

    protected string $view = 'filament.admin.pages.developer-tools';

    /**
     * Also the rule every tool component re-checks on each request
     * (see IsDeveloperTool). Guard is explicit because this can be evaluated
     * outside a panel request, where the default guard is "web".
     */
    public static function canAccess(): bool
    {
        return Auth::guard('admin')->user()?->isAdmin() ?? false;
    }
}

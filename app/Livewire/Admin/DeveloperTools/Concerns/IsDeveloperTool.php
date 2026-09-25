<?php

namespace App\Livewire\Admin\DeveloperTools\Concerns;

use App\Filament\Admin\Pages\DeveloperTools;
use Illuminate\Contracts\View\View;

/**
 * Shared by every component embedded in the Developer Tools page.
 *
 * The page itself is only reachable by super admins, but Livewire components
 * can also be driven directly through /livewire/update, so each component
 * re-checks access itself. Livewire runs boot hooks on the initial render and
 * on every later request (including action calls), so one check covers all.
 */
trait IsDeveloperTool
{
    public function bootIsDeveloperTool(): void
    {
        abort_unless(DeveloperTools::canAccess(), 403);
    }

    /**
     * Shown while the (lazy) tab content loads.
     */
    public function placeholder(): View
    {
        return view('filament.admin.developer-tools.placeholder');
    }
}

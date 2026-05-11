<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class SyncAdminPermissions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:sync-admin-permissions 
                            {--cleanup : Remove deprecated reorder and replicate permissions}
                            {--dry-run : Show what would be done without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync all permissions for Admin panel and optionally cleanup deprecated permissions';

    /**
     * Deprecated permission patterns to remove.
     */
    protected array $deprecatedPatterns = [
        'reorder_%',
        'replicate_%',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');

        if ($isDryRun) {
            $this->warn('Running in dry-run mode. No changes will be made.');
            $this->newLine();
        }

        // Step 1: Sync permissions using guardian:sync
        $this->info('Step 1: Syncing permissions from Filament Guardian...');
        
        if (!$isDryRun) {
            Artisan::call('guardian:sync', [], $this->output);
        } else {
            $this->line('  Would run: php artisan guardian:sync');
        }

        $this->newLine();

        // Step 2: Cleanup deprecated permissions if requested
        if ($this->option('cleanup')) {
            $this->info('Step 2: Cleaning up deprecated permissions (reorder, replicate)...');
            $this->cleanupDeprecatedPermissions($isDryRun);
        }

        // Step 3: Clear permission cache
        $this->info('Step 3: Clearing permission cache...');
        
        if (!$isDryRun) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            $this->line('  Permission cache cleared.');
        } else {
            $this->line('  Would clear permission cache.');
        }

        $this->newLine();
        $this->info('Permission sync completed successfully!');

        return self::SUCCESS;
    }

    /**
     * Remove deprecated reorder and replicate permissions.
     */
    protected function cleanupDeprecatedPermissions(bool $isDryRun): void
    {
        $guardName = 'admin';

        foreach ($this->deprecatedPatterns as $pattern) {
            $permissions = Permission::where('guard_name', $guardName)
                ->where('name', 'like', $pattern)
                ->get();

            if ($permissions->isEmpty()) {
                $this->line("  No permissions found matching '{$pattern}'");
                continue;
            }

            $this->line("  Found {$permissions->count()} permissions matching '{$pattern}':");

            foreach ($permissions as $permission) {
                $this->line("    - {$permission->name}");

                if (!$isDryRun) {
                    // Remove from model_has_permissions (users)
                    DB::table('model_has_permissions')
                        ->where('permission_id', $permission->id)
                        ->delete();

                    // Remove from role_has_permissions
                    DB::table('role_has_permissions')
                        ->where('permission_id', $permission->id)
                        ->delete();

                    // Delete the permission itself
                    $permission->delete();
                }
            }

            if ($isDryRun) {
                $this->line("  Would delete {$permissions->count()} permissions and their assignments.");
            } else {
                $this->line("  Deleted {$permissions->count()} permissions and their assignments.");
            }
        }

        $this->newLine();
    }
}

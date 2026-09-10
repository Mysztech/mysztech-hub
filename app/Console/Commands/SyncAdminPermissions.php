<?php

namespace App\Console\Commands;

use App\Enums\PermissionEnum;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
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
                            {--grant-global-access : Grant global_access permission to all super_admin users}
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

        // Step 2: Seed roles and permissions defined by this application.
        $this->info('Step 2: Seeding application roles and permissions...');
        $this->syncApplicationPermissions($isDryRun);

        $this->newLine();

        // Step 3: Cleanup deprecated permissions if requested
        if ($this->option('cleanup')) {
            $this->info('Step 3: Cleaning up deprecated permissions (reorder, replicate)...');
            $this->cleanupDeprecatedPermissions($isDryRun);
        }

        // Step 4: Grant global_access to super_admin users if requested
        if ($this->option('grant-global-access')) {
            $this->info('Step 4: Granting global_access permission to super_admin users...');
            $this->grantGlobalAccessToSuperAdmins($isDryRun);
        }

        // Step 5: Clear permission cache
        $this->info('Step 5: Clearing permission cache...');
        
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
     * Seed roles and permissions that are not discovered by Filament Guardian.
     */
    protected function syncApplicationPermissions(bool $isDryRun): void
    {
        $permissions = PermissionEnum::toValues();

        if ($isDryRun) {
            $this->line('  Would create the staff and super_admin roles, plus '.count($permissions).' customer/POS permissions.');
            return;
        }

        Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'admin']);

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $this->line('  Application roles and permissions are ready.');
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

    /**
     * Grant global_access permission to all super_admin users.
     */
    protected function grantGlobalAccessToSuperAdmins(bool $isDryRun): void
    {
        $guardName = 'admin';
        $superAdminRoleName = config('filament-guardian.super_admin.role_name', 'super_admin');

        // Ensure global_access permission exists
        $permission = Permission::firstOrCreate(
            ['name' => 'global_access', 'guard_name' => $guardName],
            ['name' => 'global_access', 'guard_name' => $guardName]
        );

        // Find all users with super_admin role
        $superAdminRole = Role::where('name', $superAdminRoleName)
            ->where('guard_name', $guardName)
            ->first();

        if (!$superAdminRole) {
            $this->warn("  Super admin role '{$superAdminRoleName}' not found for guard '{$guardName}'");
            return;
        }

        $superAdmins = User::role($superAdminRoleName, $guardName)->get();

        if ($superAdmins->isEmpty()) {
            $this->warn('  No super_admin users found.');
            return;
        }

        $this->line("  Found {$superAdmins->count()} super_admin user(s):");

        foreach ($superAdmins as $user) {
            $hasPermission = $user->hasDirectPermission('global_access');
            
            if ($hasPermission) {
                $this->line("    - {$user->name} ({$user->email}) - already has global_access");
                continue;
            }

            $this->line("    - {$user->name} ({$user->email})");

            if (!$isDryRun) {
                $user->givePermissionTo($permission);
            }
        }

        if ($isDryRun) {
            $this->line('  Would grant global_access permission to the above users.');
        } else {
            $this->line('  Granted global_access permission to the above users.');
        }

        $this->newLine();
    }
}

<?php

namespace App\Console\Commands;

use App\Enums\PermissionEnum;
use App\Enums\SystemRoleEnum;
use App\Models\RoleGroup;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;

class ReasignRole extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:reasign-role {--all-permissions : Sync all system permissions instead of just enum values}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync permissions to all company role groups with "Owner" name';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting permission sync for Owner role groups...');

        // Determine which permissions to sync
        if ($this->option('all-permissions')) {
            $permissions = Permission::pluck('name')->toArray();

            if(in_array(PermissionEnum::ManageInventory()->value, $permissions)) {
                $this->info('Including ManageInventory permission');
            }else{
                $this->warn('ManageInventory permission not found in the system permissions!');
                //add it if missing
                Permission::create(['name' => PermissionEnum::ManageInventory()]);
                $permissions[] = PermissionEnum::ManageInventory()->value;
            }

            $this->info('Using all system permissions (' . count($permissions) . ' total)');
        } else {
            $permissions = array_values(PermissionEnum::toValues());
            $this->info('Using PermissionEnum permissions (' . count($permissions) . ' total)');
        }

        // Get the Owner role name
        $ownerRoleName = SystemRoleEnum::Owner()->value;

        // Find all Owner role groups across all companies
        $roleGroups = RoleGroup::where('name', 'ilike', "%{$ownerRoleName}%")->get();

        if ($roleGroups->isEmpty()) {
            $this->warn("No role groups found with name containing '{$ownerRoleName}'");
            return;
        }

        $this->info("Found {$roleGroups->count()} Owner role group(s)");

        $this->withProgressBar($roleGroups, function ($roleGroup) use ($permissions) {
            // Get existing permissions
            $existingPermissions = $roleGroup->roles ?? [];

            // Merge new permissions with existing ones (avoid duplicates)
            $mergedPermissions = array_unique(array_merge($existingPermissions, $permissions));

            // Update the role group
            $roleGroup->update(['roles' => array_values($mergedPermissions)]);

            // Also sync permissions for all users assigned to this role group
            $staffMembers = $roleGroup->staffs;
            foreach ($staffMembers as $staff) {
                if ($staff->user) {
                    $staff->user->syncPermissions(array_values($mergedPermissions));
                }
            }
        });

        $this->newLine();
        $this->info('✓ Permission sync completed successfully!');
    }
}

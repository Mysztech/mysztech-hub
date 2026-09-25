<?php

use App\Enums\PermissionEnum;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    $this->createdPermissionTables = false;

    if (! Schema::hasTable('permissions')) {
        (require database_path('migrations/2024_05_21_181138_create_permission_tables.php'))->up();
        $this->createdPermissionTables = true;
    }

    // Everything below is rolled back, so a run against a pre-migrated database leaves nothing behind.
    DB::beginTransaction();
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    // Inside an admin-panel request Filament makes 'admin' the default guard; staff permissions live on 'web'.
    Auth::shouldUse('admin');

    $this->backOffice = Permission::firstOrCreate([
        'name' => PermissionEnum::AccessBackOffice()->value,
        'guard_name' => 'web',
    ]);
});

afterEach(function () {
    DB::rollBack();
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    if ($this->createdPermissionTables) {
        (require database_path('migrations/2024_05_21_181138_create_permission_tables.php'))->down();
    }
});

function impersonationUser(int $id): User
{
    $user = new User;
    $user->id = $id;
    $user->exists = true;

    return $user;
}

it('lets only platform admins impersonate', function () {
    $admin = impersonationUser(900001);
    $admin->assignRole(Role::firstOrCreate(['name' => 'Impersonation Test Admin', 'guard_name' => 'admin']));

    expect($admin->canImpersonate())->toBeTrue()
        ->and(impersonationUser(900002)->canImpersonate())->toBeFalse();
});

it('can impersonate staff who have back-office access even though the admin guard is the default', function () {
    $staff = impersonationUser(900003);
    $staff->givePermissionTo($this->backOffice);

    expect($staff->canBeImpersonated())->toBeTrue();
});

it('cannot impersonate staff without back-office access', function () {
    expect(impersonationUser(900004)->canBeImpersonated())->toBeFalse();
});

it('cannot impersonate a platform admin, even one holding the permission', function () {
    $admin = impersonationUser(900005);
    $admin->assignRole(Role::firstOrCreate(['name' => 'Impersonation Test Admin', 'guard_name' => 'admin']));
    $admin->givePermissionTo($this->backOffice);

    expect($admin->canBeImpersonated())->toBeFalse();
});

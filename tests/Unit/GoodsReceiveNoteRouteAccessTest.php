<?php

use App\Enums\PermissionEnum;

it('allows inventory roles to access goods receive notes', function () {
    $routes = config('permission-routes.permission_routes.'.PermissionEnum::ManageInventory()->value);

    expect($routes)
        ->toContain('filament.customer.resources.goods-receive-notes.index')
        ->toContain('filament.customer.resources.goods-receive-notes.create')
        ->toContain('filament.customer.resources.goods-receive-notes.view');
});

<?php
namespace App\Policies\Permissions;
use App\Enums\PermissionEnum;

class ItemsNavPermission{
    static function permissions(){
        return [
            PermissionEnum::ManageItem()->value
        ];
    }
}
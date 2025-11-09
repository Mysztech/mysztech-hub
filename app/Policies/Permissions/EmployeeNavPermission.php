<?php
namespace App\Policies\Permissions;
use App\Enums\PermissionEnum;

class EmployeeNavPermission{
    static function permissions(){
        return [
            PermissionEnum::ManageEmployee()->value
        ];
    }
}
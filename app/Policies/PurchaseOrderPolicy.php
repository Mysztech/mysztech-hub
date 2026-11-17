<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\PurchaseOrder;
use App\Models\User;

class PurchaseOrderPolicy
{
    public function viewAny(User $user): bool { return $user->can([PermissionEnum::ManageInventory()->value]); }
    public function view(User $user, PurchaseOrder $purchaseOrder): bool { return $user->can([PermissionEnum::ManageInventory()->value]); }
    public function create(User $user): bool { return $user->can([PermissionEnum::ManageInventory()->value]); }
    public function update(User $user, PurchaseOrder $purchaseOrder): bool { return $user->can([PermissionEnum::ManageInventory()->value]); }
    public function delete(User $user, PurchaseOrder $purchaseOrder): bool { return false; }
}

<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\PurchaseOrderReceipt;
use App\Models\User;

class PurchaseOrderReceiptPolicy
{
    public function viewAny(User $user): bool { return $user->can([PermissionEnum::ManageInventory()->value]); }
    public function view(User $user, PurchaseOrderReceipt $receipt): bool { return $user->can([PermissionEnum::ManageInventory()->value]); }
    public function create(User $user): bool { return $user->can([PermissionEnum::ManageInventory()->value]); }
    public function update(User $user, PurchaseOrderReceipt $receipt): bool { return false; }
    public function delete(User $user, PurchaseOrderReceipt $receipt): bool { return false; }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;
use App\Traits\KeepsDeletedPivots;

class Supplier extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    use KeepsDeletedPivots;
    
    protected $fillable = [
        'id',
        'name',
        'email',
        'phone_no',
        'description',
        'business_registration_no',
        'full_address',
        'type',
        'created_at',
        'updated_at',
    ];

    public function inventories()
    {
        return $this->hasMany(Inventory::class, 'default_supplier_id');
    }

    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class)->using(OutletSupplier::class)->withTimestamps(); //->withPivot(['id'])
    }

    public function inventoryTransactions()
    {
        return $this->hasMany(InventoryTransaction::class);
    }
}

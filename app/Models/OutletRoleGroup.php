<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class OutletRoleGroup extends Pivot
{
    use HasFactory;
    use KeepsDeletedModels;

    protected $table = 'outlet_role_group';

    protected $fillable = ['outlet_id', 'role_group_id', 'created_at', 'updated_at'];

    // Outlet Relationship
    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
}

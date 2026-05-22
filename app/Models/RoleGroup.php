<?php

namespace App\Models;

use Database\Factories\RoleGroupFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;
use App\Traits\KeepsDeletedPivots;

class RoleGroup extends Model
{
    /** @use HasFactory<RoleGroupFactory> */
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    use KeepsDeletedPivots;
    
    protected $fillable = [
        'id',
        'name',
        'company_id',
        'roles',
        'created_at',
        'updated_at'
    ];

    protected $casts = [
        'roles' => 'array',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function outlets()
    {
        return $this->belongsToMany(Outlet::class)->using(OutletRoleGroup::class)->withTimestamps(); //->withPivot(['id'])
    }

    public function staffs()
    {
        return $this->hasMany(Staff::class);
    }
}

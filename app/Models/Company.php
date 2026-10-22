<?php

namespace App\Models;

use App\Traits\KeepsDeletedPivots;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class Company extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    use KeepsDeletedPivots;

    protected $fillable = [
        'id',
        'world_country_id',
        'name',
        'license_key',
        'registered_by',
        'locale',
        'realtime_sync_enabled',
        'outlet_limit',
        'pos_device_limit',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'realtime_sync_enabled' => 'boolean',
        'outlet_limit' => 'integer',
        'pos_device_limit' => 'integer',
    ];

    public function registeredByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function outlets(): HasMany
    {
        return $this->hasMany(Outlet::class);
    }

    public function posDevices(): HasManyThrough
    {
        return $this->hasManyThrough(PosDevice::class, Outlet::class);
    }

    public function staffs(): HasMany
    {
        return $this->hasMany(Staff::class);
    }

    public function users(): HasManyThrough
    {
        return $this->hasManyThrough(User::class, Staff::class, 'user_id', 'id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function cashDrawerLogs(): HasMany
    {
        return $this->hasMany(CashDrawerLog::class);
    }

    public function features(): BelongsToMany
    {
        return $this->belongsToMany(Feature::class)
            ->using(
                CompanyFeature::class
            )
            ->withPivot('is_active')
            ->withTimestamps();
    }

    public function departmentPrinters(): HasMany
    {
        return $this->hasMany(DepartmentPrinter::class);
    }

    public function roleGroups()
    {
        return $this->hasMany(RoleGroup::class);
    }

    public function printingLogs()
    {
        return $this->hasMany(PrintingLog::class);
    }

    public function deletedSaleItems()
    {
        return $this->hasMany(DeletedSaleItem::class);
    }

    public function accessControl(): HasOne
    {
        return $this->hasOne(AccessControl::class);
    }
}

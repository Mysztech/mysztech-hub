<?php

namespace App\Models;

use App\Filament\Customer\Pages\SalesByEmployee;
use App\Observers\StaffObserver;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;
use App\Traits\KeepsDeletedPivots;

class Staff extends Model
{

    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    use KeepsDeletedPivots;

    protected $fillable = [
        'id',
        'pin',
        'user_id',
        'company_id',
        'role_group_id',
        'current_shift_id',
        'created_at',
        'updated_at'
    ];

    protected $appends = [
        'email',
    ];

    protected $casts = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class)->using(OutletStaff::class)->withTimestamps(); //->withPivot(['id'])
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    // Current shift
    public function currentShift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'current_shift_id')->withoutGlobalScopes();
    }

    // public function shifts(): HasMany
    // {
    //     return $this->hasMany(Shift::class);
    // }

    public function cashManagements(): HasMany
    {
        return $this->hasMany(CashManagement::class);
    }

    public function timecards(): HasMany
    {
        return $this->hasMany(Timecard::class);
    }

    public function roleGroup()
    {
        return $this->belongsTo(RoleGroup::class, 'role_group_id');
    }

    public function shiftsClosed()
    {
        return $this->hasMany(Shift::class, 'closed_by');
    }

    public function shiftsOpened()
    {
        return $this->hasMany(Shift::class, 'opened_by');
    }

    public function getEmailAttribute()
    {
        return $this->user?->email;
    }

    public function receiptsForOutlet()
    {
        $filters = session()->get(SalesByEmployee::getFiltersSessionKey());
        $filterOutlet = $filters['filterOutlet'] ?? [];

        if ($filterOutlet == []) {
            return $this->receipts();
        }
        return $this->hasMany(Receipt::class)->whereIn('outlet_id', $filterOutlet);
    }

    public function inventoryTransactions()
    {
        return $this->hasMany(InventoryTransaction::class, 'performed_by_id');
    }
}

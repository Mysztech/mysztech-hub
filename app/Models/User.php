<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Enums\PermissionEnum;
use BezhanSalleh\FilamentShield\Traits\HasPanelShield;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;
    use KeepsDeletedModels;

    // use HasPanelShield;
    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return $this->isAdminPanelUser();
        }

        if ($panel->getId() === 'customer') {
            // Admin guard users should not access customer panel
            if ($this->isAdminPanelUser()) {
                return false;
            }

            return $this->can(PermissionEnum::AccessBackOffice()->value);
        }

        return false;
    }

    // protected $guard_name = ['web', 'admin','api'];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'name',
        'email',
        'password',
        'phone_no',
        'created_at',
        'updated_at',
        'email_verified_at',
    ];

    // protected $appends = ['pos_permissions'];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function staff(): HasOne
    {
        return $this->hasOne(Staff::class, 'user_id', 'id');
    }

    public function getPosPermissionsAttribute(): array
    {
        $perms = $this->getPermissionNames()->toArray();
        $perms = array_filter($perms, function ($perm) {
            return str_starts_with($perm, 'pos::');
        });
        // fix array keys
        $perms = array_values($perms);

        return $perms;
    }

    /**
     * Check if user is a super admin (has full access bypass).
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    /**
     * Check if user has any admin panel role.
     */
    public function isAdminPanelUser(): bool
    {
        return $this->roles()->where('guard_name', 'admin')->exists();
    }

    /**
     * Only platform admins may impersonate (stechstudio/filament-impersonate).
     */
    public function canImpersonate(): bool
    {
        return $this->isAdminPanelUser();
    }

    /**
     * Only users who can actually sign in to the customer panel may be impersonated.
     *
     * Mirrors canAccessPanel() for the customer panel, but names the guard: this runs inside an
     * admin-panel request, where 'admin' is the default guard and staff permissions (on 'web')
     * would not be found.
     */
    public function canBeImpersonated(): bool
    {
        return ! $this->isAdminPanelUser()
            && $this->checkPermissionTo(
                PermissionEnum::AccessBackOffice()->value,
                Filament::getPanel('customer')->getAuthGuard(),
            );
    }

    /**
     * Get companies registered by this admin.
     */
    public function registeredCompanies()
    {
        return $this->hasMany(Company::class, 'registered_by');
    }

    public function errorLogs()
    {
        return $this->hasMany(ErrorLog::class);
    }
}

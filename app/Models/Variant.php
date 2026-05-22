<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;
use App\Traits\KeepsDeletedPivots;

class Variant extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    use KeepsDeletedPivots;

    protected $fillable = [
        'id',
        'name',
        'options',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            // 'variantOptions' => 'array',
            'options' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('company', function (Builder $query) {
            if (Auth::check()) {
                $query->whereHas('outlets', fn ($q) => $q->where('company_id', Auth::user()->staff->company_id));
            }
        });
    }

    public function variantOptions(): HasMany
    {
        return $this->hasMany(VariantOption::class);
    }

    public function saleVariants(): HasMany
    {
        return $this->hasMany(SaleVariant::class);
    }

    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class)->using(OutletVariant::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function getOptionCountAttribute()
    {
        return $this->variantOptions()->count();
    }
}

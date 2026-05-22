<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;
use App\Traits\KeepsDeletedPivots;

class Modifier extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    use KeepsDeletedPivots;

    protected $fillable = [
        'id',
        'name',
        'created_at',
        'updated_at'
    ];

    // protected function casts(): array
    // {
    //     return [
    //         'categories' => 'array',
    //     ];
    // }

    public function modifierOptions(): HasMany
    {
        return $this->hasMany(ModifierOption::class);
    }

    public function getOptionCountAttribute()
    {
        return $this->modifierOptions()->count();
    }

    public function saleModifiers(): HasMany
    {
        return $this->hasMany(SaleModifier::class);
    }

    public function saleModifierOptions(): HasMany
    {
        return $this->hasMany(SaleModifierOption::class);
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_modifier')->using(ItemModifier::class)->withPivot(['required_num'])->withTimestamps();
    }

    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class)->using(ModifierOutlet::class)->withTimestamps(); //->withPivot(['id'])
    }

    public function getAvailableInAttribute()
    {
        $selectedOutlets = $this->outlets()->pluck('name')->toArray();
        $allOutlets = Outlet::pluck('name')->toArray();

        if (count($selectedOutlets) === count($allOutlets) && empty(array_diff($allOutlets, $selectedOutlets))) {
            return 'Available in all outlets';
        }

        return 'Available in ' . implode(', ', $selectedOutlets);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->using(CategoryModifier::class)->withTimestamps();
    }
}

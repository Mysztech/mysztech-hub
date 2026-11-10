<?php

namespace App\Models;

use App\Observers\ModifierOptionObserver;
use App\Traits\HasOutletsThroughRelation;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

class ModifierOption extends Model implements Sortable
{
    use HasFactory;
    use SortableTrait;
    use HasUlids;
    use HasOutletsThroughRelation;
    use KeepsDeletedModels;
    
    protected $fillable = [
        'id',
        'modifier_id',
        'sale_modifier_id',
        'name',
        'price',
        'cost',
        'order_column',
        'created_at',
        'updated_at'
    ];


    public function buildSortQuery()
    {
        return static::query()->where('modifier_id', $this->modifier_id);
    }

    public function modifier(): BelongsTo
    {
        return $this->belongsTo(Modifier::class);
    }

    public function saleModifierOptions(): HasMany
    {
        return $this->hasMany(SaleModifierOption::class);
    }
}

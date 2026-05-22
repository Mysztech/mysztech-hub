<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;
use App\Traits\KeepsDeletedPivots;

class OrderOption extends Model implements Sortable
{
    use HasFactory;
    use SortableTrait;
    use HasUlids;
    use KeepsDeletedModels;
    use KeepsDeletedPivots;
    
    protected $fillable = [
        'id',
        'name',
        'outlet_id',
        'order_column',
        'created_at',
        'updated_at'
    ];

    public function buildSortQuery()
    {
        return static::query()->where('outlet_id', $this->outlet_id);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function taxes(): BelongsToMany
    {
        return $this->belongsToMany(Tax::class)->using(OrderOptionTax::class)->withTimestamps(); //->withPivot(['id'])
    }

    public function getIsDefaultAttribute()
    {
        return $this->isFirstInOrder();
    }
}

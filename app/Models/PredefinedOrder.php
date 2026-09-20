<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

class PredefinedOrder extends Model implements Sortable
{
    use HasFactory;
    use SortableTrait;
    use HasUlids;
    use KeepsDeletedModels;

    protected $fillable = [
        'id',
        'outlet_id',
        'name',
        'is_occupied',
        'remarks',
        'order_column',
        'table_id',
        'table_name',
        'is_custom',
        'created_at',
        'updated_at'
    ];

    public function buildSortQuery()
    {
        return static::query()->where('outlet_id', $this->outlet_id);
    }

    protected function casts(): array
    {
        return [
            'is_occupied' => 'boolean',
            'is_custom' => 'boolean',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'predefined_order_id');
    }

    /**
     * The sale currently occupying this open order (the newest linked one).
     */
    public function sale(): HasOne
    {
        return $this->hasOne(Sale::class, 'predefined_order_id')->latestOfMany();
    }
}

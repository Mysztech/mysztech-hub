<?php

namespace App\Models;

use App\Observers\ItemPackagingUnitObserver;
use App\Traits\HasOutletsThroughRelation;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[ObservedBy(ItemPackagingUnitObserver::class)]
class ItemPackagingUnit extends Pivot
{
    use HasOutletsThroughRelation;

    protected $table = 'item_packaging_unit';

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = [
        'item_id',
        'unit_item_id',
        'quantity',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
        ];
    }

    protected function setKeysForSaveQuery($query): Builder
    {
        return $this->setKeysForSelectQuery($query);
    }

    protected function setKeysForSelectQuery($query): Builder
    {
        return $query
            ->where('item_id', $this->getOriginal('item_id', $this->getAttribute('item_id')))
            ->where('unit_item_id', $this->getOriginal('unit_item_id', $this->getAttribute('unit_item_id')));
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function unitItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'unit_item_id');
    }
}

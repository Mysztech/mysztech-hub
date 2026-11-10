<?php

namespace App\Models;

use App\Observers\ItemPackagingSetObserver;
use App\Traits\HasOutletsThroughRelation;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy(ItemPackagingSetObserver::class)]
class ItemPackagingSet extends Model
{
    use HasOutletsThroughRelation;
    use HasUlids;

    protected $fillable = [
        'item_id',
        'name',
        'selection_count',
        'order_column',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function choices(): HasMany
    {
        return $this->hasMany(ItemPackagingSetItem::class)->orderBy('created_at');
    }
}

<?php

namespace App\Models;

use App\Observers\ItemPackagingSetItemObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(ItemPackagingSetItemObserver::class)]
class ItemPackagingSetItem extends Model
{
    use HasUlids;

    protected $fillable = [
        'item_packaging_set_id',
        'unit_item_id',
    ];

    public function packagingSet(): BelongsTo
    {
        return $this->belongsTo(ItemPackagingSet::class, 'item_packaging_set_id');
    }

    public function unitItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'unit_item_id');
    }

    public function outlets()
    {
        $query = Outlet::withoutGlobalScopes();
        $set = $this->packagingSet;

        if ($set?->item_id) {
            $query->whereHas('items', fn ($items) => $items->whereKey($set->item_id));
        } else {
            $query->whereRaw('1 = 0');
        }

        if (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2)[1]['function'] === '__get') {
            return $query->get();
        }

        return $query;
    }
}

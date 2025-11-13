<?php

namespace App\Models;

use App\Observers\ItemModifierObserver;
use App\Traits\HasOutletsThroughRelation;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
// use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class ItemModifier extends Pivot
{
    use HasOutletsThroughRelation;
    // use KeepsDeletedModels;
    protected $table = 'item_modifier';

    protected $fillable = [
        'item_id',
        'modifier_id',
        'created_at',
        'updated_at'
    ];

    // Relationships
    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function modifier()
    {
        return $this->belongsTo(Modifier::class);
    }
}

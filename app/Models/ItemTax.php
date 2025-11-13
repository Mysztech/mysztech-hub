<?php

namespace App\Models;

use App\Observers\ItemTaxObserver;
use App\Traits\HasOutletsThroughRelation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class ItemTax extends Pivot
{
    use HasFactory;
    use HasOutletsThroughRelation;
    // use KeepsDeletedModels;
    protected $table = 'item_tax';
    protected $fillable = [
        'item_id',
        'tax_id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get the tax that owns the item tax.
     *
     * @return BelongsTo
     */
    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }

    /**
     * Get the item that owns the item tax.
     *
     * @return BelongsTo
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}

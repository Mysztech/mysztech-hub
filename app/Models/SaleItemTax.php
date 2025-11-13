<?php

namespace App\Models;

use App\Observers\SaleItemTaxObserver;
use App\Traits\HasOutletsThroughRelation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class SaleItemTax extends Pivot
{
    use HasFactory;
    use HasOutletsThroughRelation;
    use KeepsDeletedModels;

    protected $table = 'sale_item_tax';

    protected $fillable = ['sale_item_id', 'tax_id', 'created_at', 'updated_at'];

    /**
     * Get the tax that owns the sale item tax.
     *
     * @return BelongsTo
     */
    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class)->withoutGlobalScopes();
    }

    /**
     * Get the sale item that owns the sale item tax.
     *
     * @return BelongsTo
     */
    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(SaleItem::class)->withoutGlobalScopes();
    }
}

<?php

namespace App\Models;

use App\Observers\OrderOptionTaxObserver;
use App\Traits\HasOutletsThroughRelation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class OrderOptionTax extends Pivot
{
    use HasFactory;
    use HasOutletsThroughRelation;
    use KeepsDeletedModels;


    protected $table = 'order_option_tax';

    protected $fillable = ['order_option_id', 'tax_id', 'created_at', 'updated_at'];

    /**
     * Get the tax that owns the order option tax.
     *
     * @return BelongsTo
     */
    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class)->withoutGlobalScopes();
    }

    /**
     * Get the order option that owns the order option tax.
     *
     * @return BelongsTo
     */
    public function orderOption(): BelongsTo
    {
        return $this->belongsTo(OrderOption::class)->withoutGlobalScopes();
    }
}

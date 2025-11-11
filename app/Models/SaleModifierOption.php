<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class SaleModifierOption extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    protected $fillable = [
        'id',
        'sale_modifier_id',
        'modifier_option_id',
        'created_at',
        'updated_at'
    ];

    protected $casts = [];

    // Relations
    public function saleModifier()
    {
        return $this->belongsTo(SaleModifier::class);
    }

    public function modifierOption()
    {
        return $this->belongsTo(ModifierOption::class);
    }

    /**
     * Get the outlets associated with this sale modifier option.
     * This relationship is used by the DataChangeEventService.
     *
     * @return Collection|Builder
     */
    public function outlets()
    {
        // The relationship chain is: 
        // SaleModifierOption -> SaleModifier -> SaleItem -> Sale -> Outlet

        // Check if this is being called as a property or a method
        $isCalledAsProperty = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2)[1]['function'] === '__get';

        // Start with a query builder for outlets
        $query = Outlet::withoutGlobalScopes();

        // We need to use a custom query to navigate this complex relationship chain
        $saleModifier = $this->saleModifier;

        if ($saleModifier) {
            $saleItem = $saleModifier->saleItem;

            if ($saleItem) {
                $sale = $saleItem->sale;

                if ($sale && $sale->outlet_id) {
                    $query->where('id', $sale->outlet_id);
                }
            }
        }

        // If called as a property, return the collection
        if ($isCalledAsProperty) {
            return $query->get();
        }

        // Otherwise return the query builder for further chaining
        return $query;
    }
}

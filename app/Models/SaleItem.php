<?php

namespace App\Models;

use App\Observers\SaleItemObserver;
use App\Traits\HasOutletsThroughRelation;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;


class SaleItem extends Model
{
    use HasFactory;
    use HasUlids;
    use HasOutletsThroughRelation;
    use KeepsDeletedModels;
    protected $fillable = [
        'id',
        'item_id',
        'category_id',
        'sale_id',
        'inventory_id',
        'price',
        'base_price',
        'quantity',
        'quantity_printed',
        'comments',
        'variant_option_id',
        'cost',
        'sold_by',
        'is_voided',
        'is_printed_voided',
        'is_printed_kitchen',
        'discount_total',
        'tax_after_discount',
        'total_after_disc_and_tax',
        'modifier_json',
        'variant_option_json',
        'created_at',
        'updated_at',
        'tax_included_after_discount',
        'sale_modifier_count',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'base_price' => 'decimal:2',
        'quantity' => 'decimal:2',
        'quantity_printed' => 'decimal:2',
        'cost' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'tax_after_discount' => 'decimal:2',
        'tax_included_after_discount' => 'decimal:2',
        'total_after_disc_and_tax' => 'decimal:2',
        'is_voided' => 'boolean',
        'is_printed_voided' => 'boolean',
        'is_printed_kitchen' => 'boolean',
        'modifier_json' => 'array',
        'variant_option_json' => 'array'
    ];

    protected static function booted()
    {
        static::saved(function ($saleItem) {
            $saleItem->sale->updateSaleItemCount();
        });

        static::deleted(function ($saleItem) {
            $saleItem->sale->updateSaleItemCount();
        });
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function inventory()
    {
        return $this->belongsTo(Inventory::class);
    }
}

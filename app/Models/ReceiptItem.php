<?php

namespace App\Models;

use App\Enums\ItemSoldByEnum;
use App\Observers\ReceiptItemObserver;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class ReceiptItem extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    protected $fillable = [
        'id',
        'receipt_id',
        'item_id',
        'sku',
        'barcode',
        'name',
        'price',
        'quantity',
        'total_discount',
        'total_tax',
        'net_sale',
        'category',
        'is_refunded',
        'modifiers',
        'variants',
        'discounts',
        'taxes',
        'tax_included_after_discount',
        'category_id',
        'cost', //cost per item
        'sold_by',
        'unit',
        'comment',
        'gross_amount', //qty * price
        'total_refunded',
        'created_at',
        'updated_at'
    ];

    protected $casts = [
        'id' => 'string',
        'receipt_id' => 'string',
        'item_id' => 'string',
        'sku' => 'string',
        'barcode' => 'string',
        'name' => 'string',
        'category' => 'string',
        'category_id' => 'string',
        'sold_by' => 'string',
        'comment' => 'string',
        'modifiers' => 'array',
        'variants' => 'array',
        'discounts' => 'array',
        'taxes' => 'array',
        'total_refunded' => 'double',
        'gross_amount' => 'double',
        'tax_included_after_discount' => 'double',
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * Get the formatted quantity based on sold_by property.
     * 
     * @return string
     */
    public function getFormattedQuantityAttribute(): string
    {
        if ($this->sold_by == ItemSoldByEnum::Measurement()->value) {
            return number_format($this->quantity, 3);
        }

        return number_format($this->quantity, 0);
    }
}

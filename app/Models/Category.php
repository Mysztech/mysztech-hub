<?php

namespace App\Models;

use App\Enums\ItemSoldByEnum;
use App\Models\Scopes\CompanyScope;
use App\Observers\CategoryObserver;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;
use App\Traits\KeepsDeletedPivots;

class Category extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    use KeepsDeletedPivots;
    
    protected $fillable = [
        'id',
        'name',
        'color',
        'company_id',
        'created_at',
        'updated_at'
    ];

    protected $casts = [];

    protected $appends = [
        'formatted_quantity'
    ];

    /**
     * Get the formatted quantity based on sold_by type
     *
     * @return mixed
     */
    public function getFormattedQuantityAttribute()
    {
        // Get the sum of quantities for non-refunded items
        $state = $this->receiptItems()
            ->where('is_refunded', false)
            ->sum('quantity');

        // Get all receipt items for this category
        $receiptItems = $this->receiptItems()
            ->where('is_refunded', false)
            ->get();

        // If no items, return 0
        if ($receiptItems->isEmpty()) {
            return 0;
        }

        // Import the enum
        $itemEnum = ItemSoldByEnum::class;

        // Check if all items are sold by the same method using the enum
        $allSoldByItem = $receiptItems->every(function ($item) use ($itemEnum) {
            return $item->sold_by == $itemEnum::Item()->value;
        });

        $allSoldByMeasurement = $receiptItems->every(function ($item) use ($itemEnum) {
            return $item->sold_by == $itemEnum::Measurement()->value;
        });

        // If all items are sold by item, return integer
        if ($allSoldByItem) {
            return (int) $state;
        }

        // If all items are sold by measurement, return float
        if ($allSoldByMeasurement) {
            return number_format((float) $state, 3);
        }

        // If mixed, return float
        return number_format((float) $state, 3);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function categories()
    {
        return $this->hasMany(Category::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function pageItems(): HasMany
    {
        return $this->hasMany(PageItem::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function receiptItems(): HasMany
    {
        return $this->hasMany(ReceiptItem::class);
    }

    public function receipts(): HasManyThrough
    {
        return $this->hasManyThrough(
            Receipt::class,     // Final model
            ReceiptItem::class, // Intermediate model
            'category_id',      // FK on ReceiptItem table
            'id',               // FK on Receipt table (usually ReceiptItem has receipt_id)
            'id',               // Local key on Category table
            'receipt_id'        // Local key on ReceiptItem table
        )->distinct();
    }


    public function discounts(): BelongsToMany
    {
        return $this->belongsToMany(Discount::class)->using(CategoryDiscount::class)->withTimestamps(); //->withPivot(['id'])
    }

    public function modifiers(): BelongsToMany
    {
        return  $this->belongsToMany(Modifier::class)->using(CategoryModifier::class)->withTimestamps(); //->withPivot(['id'])
    }

    public function taxes(): BelongsToMany
    {
        return $this->belongsToMany(Tax::class)->using(CategoryTax::class)->withTimestamps(); //->withPivot(['id'])
    }
}

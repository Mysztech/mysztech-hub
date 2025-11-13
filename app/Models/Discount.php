<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class Discount extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;

    protected $fillable = [
        'id',
        'name',
        'type',
        'option',
        'value',
        'valid_from',
        'valid_to',
        'created_at',
        'updated_at'
    ];

    protected function casts(): array
    {
        return [
            'valid_from' => 'datetime',
            'valid_to' => 'datetime',
        ];
    }


    public function saleItems(): BelongsToMany
    {
        return $this->belongsToMany(SaleItem::class)->using(DiscountSaleItem::class)->withTimestamps(); //->withPivot(['id'])
    }

    public function pageItem(): MorphOne
    {
        return $this->morphOne(PageItem::class, 'pageItemable');
    }

    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class)->using(DiscountOutlet::class)->withTimestamps(); //->withPivot(['id'])
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->using(DiscountCategory::class)->withTimestamps(); //->withPivot(['id'])
    }


    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class)->using(DiscountItem::class)->withTimestamps(); //->withPivot(['id'])
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;
use App\Traits\KeepsDeletedPivots;

class Tax extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    use KeepsDeletedPivots;
    protected $fillable = [
        'id',
        'name',
        'rate',
        'type',
        'option',
        'is_order_option_checked',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'is_order_option_checked' => 'boolean',
            // 'items' => 'array',
            // 'outlets' => 'array',
            // 'categories' => 'array',
            // 'orderOptions' => 'array',
        ];
    }

    public function saleItems(): BelongsToMany
    {
        return $this->belongsToMany(SaleItem::class, 'tax_saleitem')->using(SaleItemTax::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_tax')->using(ItemTax::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class, 'outlet_tax')->using(OutletTax::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_tax')->using(CategoryTax::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function orderOptions(): BelongsToMany
    {
        return $this->belongsToMany(OrderOption::class, 'order_option_tax')->using(OrderOptionTax::class)->withTimestamps(); // ->withPivot(['id'])
    }
}

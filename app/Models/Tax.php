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
        return $this->belongsToMany(SaleItem::class)->using(SaleItemTax::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class)->using(ItemTax::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class)->using(OutletTax::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->using(CategoryTax::class)->withTimestamps(); // ->withPivot(['id'])
    }

    public function orderOptions(): BelongsToMany
    {
        return $this->belongsToMany(OrderOption::class)->using(OrderOptionTax::class)->withTimestamps(); // ->withPivot(['id'])
    }
}

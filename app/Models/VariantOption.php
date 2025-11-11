<?php

namespace App\Models;

use App\Observers\VariantOptionObserver;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

// class VariantOption extends Model
class VariantOption extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;

    protected $fillable = [
        'id',
        'variant_id',
        'sku',
        'barcode',
        'name',
        'price',
        'cost',
        'order_column',
        'created_at',
        'updated_at'
    ];

    protected $casts = [];


    public function buildSortQuery()
    {
        return static::query()->where('variant_id', $this->variant_id);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class, 'variant_id');
    }

    public function saleVariantOptions(): HasMany
    {
        return $this->hasMany(SaleVariantOption::class);
    }
}

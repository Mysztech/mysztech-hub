<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class SaleVariantOption extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;
    protected $fillable = [
        'id',
        'variant_option_id',
        'created_at',
        'updated_at'
    ];

    protected $casts = [];

    public function variantOption(): BelongsTo
    {
        return $this->belongsTo(VariantOption::class, 'variant_option_id');
    }

    public function saleVariants(): HasMany
    {
        return $this->hasMany(SaleVariant::class);
    }
}

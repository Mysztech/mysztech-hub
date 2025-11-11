<?php

namespace App\Models;

use App\Observers\SaleVariantObserver;
use App\Traits\HasOutletsThroughRelation;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class SaleVariant extends Model
{
    use HasFactory;
    use HasUlids;
    use HasOutletsThroughRelation;
    use KeepsDeletedModels;
    protected $fillable = [
        'id',
        'sale_item_id',
        'sale_variant_option_id',
        'variant_id',
        'created_at',
        'updated_at'
    ];

    protected $casts = [];
}

<?php

namespace App\Models;

use App\Observers\DiscountItemObserver;
use App\Observers\DiscountSaleItemObserver;
use App\Traits\HasOutletsThroughRelation;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class DiscountSaleItem extends Pivot
{
    use HasFactory;
    use HasOutletsThroughRelation;
    use KeepsDeletedModels;

    protected $table = 'discount_sale_item';
    protected $fillable = ['discount_id', 'sale_item_id', 'created_at', 'updated_at'];
}

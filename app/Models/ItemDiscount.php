<?php

namespace App\Models;

use App\Observers\ItemDiscountObserver;
use App\Traits\HasOutletsThroughRelation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class ItemDiscount extends Pivot
{
    use HasFactory;
    use HasOutletsThroughRelation;
    use KeepsDeletedModels;

    protected $table = 'discount_item';

    protected $fillable = ['item_id', 'discount_id', 'created_at', 'updated_at'];
}

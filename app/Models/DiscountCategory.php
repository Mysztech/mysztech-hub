<?php

namespace App\Models;

use App\Observers\DiscountCategoryObserver;
use App\Traits\HasOutletsThroughRelation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;

class DiscountCategory extends Pivot
{
    use HasFactory;
    use HasOutletsThroughRelation;


    protected $table = 'discount_category';

    protected $fillable = ['discount_id', 'category_id', 'created_at', 'updated_at'];
}

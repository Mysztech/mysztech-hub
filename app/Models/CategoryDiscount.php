<?php

namespace App\Models;

use App\Observers\CategoryDiscountObserver;
use App\Traits\HasOutletsThroughRelation;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class CategoryDiscount extends Pivot
{
    use HasFactory;
    use HasOutletsThroughRelation;
    use KeepsDeletedModels;
    protected $table = 'category_discount';


    protected $fillable = ['discount_id', 'category_id', 'created_at', 'updated_at'];

    /**
     * Get the discount that owns the category discount.
     *
     * @return BelongsTo
     */
    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class)->withoutGlobalScopes();
    }

    /**
     * Get the category that owns the category discount.
     *
     * @return BelongsTo
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withoutGlobalScopes();
    }
}

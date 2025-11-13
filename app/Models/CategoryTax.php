<?php

namespace App\Models;

use App\Observers\CategoryTaxObserver;
use App\Traits\HasOutletsThroughRelation;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class CategoryTax extends Pivot
{
    use HasFactory;
    use HasOutletsThroughRelation;
    use KeepsDeletedModels;


    protected $table = 'category_tax';

    protected $fillable = ['tax_id', 'category_id', 'created_at', 'updated_at'];

    /**
     * Get the tax that owns the category tax.
     *
     * @return BelongsTo
     */
    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class)->withoutGlobalScopes();
    }

    /**
     * Get the category that owns the category tax.
     *
     * @return BelongsTo
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withoutGlobalScopes();
    }
}

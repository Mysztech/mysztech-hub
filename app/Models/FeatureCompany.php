<?php

namespace App\Models;

use App\Observers\FeatureCompanyObserver;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class FeatureCompany extends Pivot
{
    use HasFactory;
    use KeepsDeletedModels;

    protected $table = 'company_feature';

    protected $fillable = ['feature_id', 'company_id', 'is_active', 'created_at', 'updated_at'];

    public function feature(): BelongsTo
    {
        return $this->belongsTo(Feature::class);
    }

    /**
     * Get the company that owns the feature company.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}

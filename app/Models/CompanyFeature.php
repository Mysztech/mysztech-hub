<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;



class CompanyFeature extends Pivot
{
    use HasFactory;
    // use KeepsDeletedModels;


    protected $fillable = ['company_id', 'feature_id', 'is_active', 'created_at', 'updated_at'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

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

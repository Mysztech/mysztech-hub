<?php

namespace App\Models;

use App\Enums\RoleEnum;
use App\Observers\FeatureObserver;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;
use App\Traits\KeepsDeletedPivots;


class Feature extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedPivots;

    protected $fillable = ['id', 'name', 'description', 'icon', 'created_at', 'updated_at'];

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class)
            ->using(CompanyFeature::class)
            ->withPivot('is_active')
            ->withTimestamps();
    }
}

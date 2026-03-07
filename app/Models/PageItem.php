<?php

namespace App\Models;

use App\Observers\PageItemObserver;
use App\Traits\HasOutletsThroughRelation;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class PageItem extends Model
{
    use HasFactory;
    use HasUlids;
    use HasOutletsThroughRelation;
    use KeepsDeletedModels;
    
    protected $fillable = [
        'id',
        'page_id',
        'page_itemable_id',
        'page_itemable_type',
        'sort',
        'created_at',
        'updated_at'
    ];

    protected $casts = [];

    public function page()
    {
        return $this->belongsTo(Page::class);
    }

    /**
     * Custom finder for create operation
     * Just find by ID if provided
     */
    public static function findExistingForCreate($data, $modelId = null)
    {
        if ($modelId !== null) {
            return static::withoutGlobalScopes()->where('id', $modelId)->first();
        }

        return null;
    }

    /**
     * Custom finder for update operation
     * Just find by ID
     */
    public static function findExistingForUpdate($modelId, $data)
    {
        return static::withoutGlobalScopes()->find($modelId);
    }
}

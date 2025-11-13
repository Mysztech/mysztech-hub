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
     * Checks for unique combination of page_id and sort
     */
    public static function findExistingForCreate($data, $modelId = null)
    {
        if (isset($data['page_id']) && isset($data['sort'])) {
            return static::withoutGlobalScopes()
                ->where('page_id', $data['page_id'])
                ->where('sort', $data['sort'])
                ->first();
        }

        // Fallback to default behavior if page_id or sort is missing
        if ($modelId !== null) {
            return static::withoutGlobalScopes()->where('id', $modelId)->first();
        }

        return null;
    }

    /**
     * Custom finder for update operation
     * Handles unique combination of page_id and sort with conflict resolution
     */
    public static function findExistingForUpdate($modelId, $data)
    {
        // First try to find by ID
        $model = static::withoutGlobalScopes()->find($modelId);

        if ($model) {
            // Check if updating would create a duplicate page_id + sort combination
            if (isset($data['page_id']) && isset($data['sort'])) {
                $conflictingModel = static::withoutGlobalScopes()
                    ->where('page_id', $data['page_id'])
                    ->where('sort', $data['sort'])
                    ->where('id', '!=', $modelId)
                    ->first();

                if ($conflictingModel) {
                    // Return the conflicting model and mark the original for deletion
                    // We'll handle this in the update logic
                    $model->_shouldDelete = true;
                    $conflictingModel->_originalModel = $model;
                    return $conflictingModel;
                }
            }

            return $model;
        } else {
            // Model not found by ID, try to find by page_id and sort if available
            if (isset($data['page_id']) && isset($data['sort'])) {
                return static::withoutGlobalScopes()
                    ->where('page_id', $data['page_id'])
                    ->where('sort', $data['sort'])
                    ->first();
            }
        }

        return null;
    }
}

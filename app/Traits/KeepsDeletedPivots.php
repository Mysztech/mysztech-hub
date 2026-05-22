<?php

namespace App\Traits;

use App\Models\DeletedPivot;
use App\Relations\BelongsToManyWithDeletedPivots;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Trait KeepsDeletedPivots
 *
 * This trait automatically keeps track of deleted pivot table records.
 * Just add `use KeepsDeletedPivots;` to your model and all BelongsToMany
 * relationships will automatically preserve detached pivot data.
 *
 * Usage:
 *   1. Add `use KeepsDeletedPivots;` to your model
 *   2. That's it! All detach/sync operations will auto-preserve pivot data
 *
 * Optional:
 *   - Override `pivotRelationsToKeep()` to limit which relationships are tracked
 *   - Override `shouldKeepPivot()` for conditional keeping
 *
 * @mixin \Illuminate\Database\Eloquent\Model
 */
trait KeepsDeletedPivots
{
    /**
     * Define which BelongsToMany relationships should keep deleted pivots.
     * Return empty array to keep ALL relationships (default behavior).
     * Return specific relationship names to only keep those.
     *
     * @return array<string> Array of relationship method names (empty = all)
     */
    public function pivotRelationsToKeep(): array
    {
        return []; // Empty means keep all
    }

    /**
     * Determine if pivot data should be kept for a specific relationship.
     * Override this for conditional keeping logic.
     */
    public function shouldKeepPivot(string $relationName): bool
    {
        $relationsToKeep = $this->pivotRelationsToKeep();

        // If empty array, keep all relationships
        if (empty($relationsToKeep)) {
            return true;
        }

        return in_array($relationName, $relationsToKeep);
    }

    /**
     * Get the DeletedPivot model class name.
     */
    public static function getDeletedPivotClassName(): string
    {
        return DeletedPivot::class;
    }

    /**
     * Override the default belongsToMany to use our custom class that auto-keeps pivots.
     *
     * @param  string  $related
     * @param  string|null  $table
     * @param  string|null  $foreignPivotKey
     * @param  string|null  $relatedPivotKey
     * @param  string|null  $parentKey
     * @param  string|null  $relatedKey
     * @param  string|null  $relation
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function belongsToMany($related, $table = null, $foreignPivotKey = null, $relatedPivotKey = null, $parentKey = null, $relatedKey = null, $relation = null)
    {
        // If $relation is null, get the calling method name
        if (is_null($relation)) {
            $relation = $this->guessBelongsToManyRelation();
        }

        $instance = $this->newRelatedInstance($related);

        $foreignPivotKey = $foreignPivotKey ?: $this->getForeignKey();
        $relatedPivotKey = $relatedPivotKey ?: $instance->getForeignKey();

        if (is_null($table)) {
            $table = $this->joiningTable($related, $instance);
        }

        return new BelongsToManyWithDeletedPivots(
            $instance->newQuery(),
            $this,
            $table,
            $foreignPivotKey,
            $relatedPivotKey,
            $parentKey ?: $this->getKeyName(),
            $relatedKey ?: $instance->getKeyName(),
            $relation
        );
    }

    /**
     * Get the relationship name of the belongsToMany.
     */
    protected function guessBelongsToManyRelation(): string
    {
        return debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 4)[3]['function'];
    }

    /**
     * Store deleted pivot data.
     */
    public function storeDeletedPivots(BelongsToMany $relation, Collection $pivotData): void
    {
        $deletedPivotClass = static::getDeletedPivotClassName();
        $parentModel = $this->getMorphClass();
        $relatedModel = $relation->getRelated()->getMorphClass();
        $pivotTable = $relation->getTable();
        $foreignKey = $relation->getForeignPivotKeyName();
        $relatedKey = $relation->getRelatedPivotKeyName();

        // Get pivot columns to store (excluding foreign keys)
        $pivotColumns = $this->getPivotColumnsToStore($relation, $foreignKey, $relatedKey);

        foreach ($pivotData as $pivot) {
            $pivotArray = (array) $pivot;

            // Extract additional pivot values (excluding foreign keys)
            $additionalValues = array_intersect_key($pivotArray, array_flip($pivotColumns));

            $deletedPivotClass::create([
                'pivot_table' => $pivotTable,
                'parent_model' => $parentModel,
                'parent_key' => $pivotArray[$foreignKey],
                'related_model' => $relatedModel,
                'related_key' => $pivotArray[$relatedKey],
                'pivot_values' => ! empty($additionalValues) ? $additionalValues : null,
            ]);
        }
    }

    /**
     * Get the pivot columns to store (excluding the foreign keys).
     */
    protected function getPivotColumnsToStore(BelongsToMany $relation, string $foreignKey, string $relatedKey): array
    {
        $allColumns = DB::getSchemaBuilder()->getColumnListing($relation->getTable());

        return array_filter($allColumns, function ($column) use ($foreignKey, $relatedKey) {
            return ! in_array($column, [$foreignKey, $relatedKey, 'id']);
        });
    }

    /**
     * Get pivot data for the records that will be detached.
     */
    public function getPivotDataToKeep(BelongsToMany $relation, mixed $ids = null): Collection
    {
        $query = DB::table($relation->getTable())
            ->where($relation->getForeignPivotKeyName(), $this->getKey());

        if ($ids !== null) {
            $ids = $this->normalizePivotIds($ids);
            $query->whereIn($relation->getRelatedPivotKeyName(), array_keys($ids));
        }

        return $query->get();
    }

    /**
     * Normalize IDs to an associative array.
     */
    public function normalizePivotIds(mixed $ids): array
    {
        if ($ids instanceof Collection) {
            $ids = $ids->all();
        }

        if (! is_array($ids)) {
            $ids = [$ids];
        }

        // If it's a list (sequential array), convert to associative
        if (array_keys($ids) === range(0, count($ids) - 1)) {
            $ids = array_fill_keys($ids, []);
        }

        return $ids;
    }

    /**
     * Get all deleted pivots for a specific relationship.
     */
    public function deletedPivots(string $relationName): Builder
    {
        $relation = $this->{$relationName}();
        $deletedPivotClass = static::getDeletedPivotClassName();

        return $deletedPivotClass::query()
            ->where('pivot_table', $relation->getTable())
            ->where('parent_model', $this->getMorphClass())
            ->where('parent_key', $this->getKey());
    }

    /**
     * Get all deleted pivots for this model (across all relationships).
     */
    public function allDeletedPivots(): Builder
    {
        $deletedPivotClass = static::getDeletedPivotClassName();

        return $deletedPivotClass::query()
            ->where('parent_model', $this->getMorphClass())
            ->where('parent_key', $this->getKey());
    }

    /**
     * Restore a specific deleted pivot relationship.
     *
     * @param int $deletedPivotId The ID of the DeletedPivot record
     * @param Closure|null $beforeRestoring Optional callback to modify data before restoring
     * @return bool
     */
    public function restoreDeletedPivot(int $deletedPivotId, ?Closure $beforeRestoring = null): bool
    {
        $deletedPivotClass = static::getDeletedPivotClassName();

        $deletedPivot = $deletedPivotClass::findOrFail($deletedPivotId);

        return $deletedPivot->restore($beforeRestoring);
    }

    /**
     * Restore all deleted pivots for a specific relationship.
     */
    public function restoreAllDeletedPivots(string $relationName, ?Closure $beforeRestoring = null): int
    {
        $restored = 0;

        $this->deletedPivots($relationName)->each(function (DeletedPivot $deletedPivot) use (&$restored, $beforeRestoring) {
            if ($deletedPivot->restore($beforeRestoring)) {
                $restored++;
            }
        });

        return $restored;
    }

    /**
     * Delete all deleted pivot records for this model without restoring.
     */
    public function forgetDeletedPivots(?string $relationName = null): int
    {
        $query = $relationName
            ? $this->deletedPivots($relationName)
            : $this->allDeletedPivots();

        return $query->delete();
    }

    /**
     * Prune deleted pivot records older than 3 months.
     *
     * @return int Number of pruned records
     */
    public static function pruneDeletedPivots(): int
    {
        $deletedPivotClass = static::getDeletedPivotClassName();

        return $deletedPivotClass::olderThanThreeMonths()->delete();
    }
}

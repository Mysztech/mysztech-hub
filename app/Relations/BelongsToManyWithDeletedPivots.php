<?php

namespace App\Relations;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

/**
 * Custom BelongsToMany relationship that automatically keeps deleted pivot data.
 * This class overrides detach() and sync() to preserve pivot records before removal.
 */
class BelongsToManyWithDeletedPivots extends BelongsToMany
{
    /**
     * Whether to keep deleted pivots (can be disabled temporarily).
     */
    protected bool $shouldKeepPivots = true;

    /**
     * Detach models from the relationship.
     * Automatically keeps pivot data before detaching.
     *
     * @param  mixed  $ids
     * @param  bool  $touch
     * @return int
     */
    public function detach($ids = null, $touch = true)
    {
        if ($this->shouldKeepPivots && $this->parentShouldKeepPivot()) {
            $this->keepPivotData($ids);
        }

        return parent::detach($ids, $touch);
    }

    /**
     * Sync the intermediate tables with a list of IDs.
     * Automatically keeps pivot data for removed relationships.
     *
     * @param  \Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Model|array  $ids
     * @param  bool  $detaching
     * @return array
     */
    public function sync($ids, $detaching = true)
    {
        if ($this->shouldKeepPivots && $detaching && $this->parentShouldKeepPivot()) {
            $this->keepPivotDataForSync($ids);
        }

        return parent::sync($ids, $detaching);
    }

    /**
     * Sync the intermediate tables with a list of IDs without detaching.
     *
     * @param  \Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Model|array  $ids
     * @return array
     */
    public function syncWithoutDetaching($ids)
    {
        return $this->sync($ids, false);
    }

    /**
     * Detach without keeping pivot data.
     *
     * @param  mixed  $ids
     * @param  bool  $touch
     * @return int
     */
    public function detachWithoutKeeping($ids = null, $touch = true)
    {
        $this->shouldKeepPivots = false;

        try {
            return parent::detach($ids, $touch);
        } finally {
            $this->shouldKeepPivots = true;
        }
    }

    /**
     * Sync without keeping pivot data.
     *
     * @param  \Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Model|array  $ids
     * @param  bool  $detaching
     * @return array
     */
    public function syncWithoutKeeping($ids, $detaching = true)
    {
        $this->shouldKeepPivots = false;

        try {
            return parent::sync($ids, $detaching);
        } finally {
            $this->shouldKeepPivots = true;
        }
    }

    /**
     * Check if the parent model should keep pivot data for this relationship.
     */
    protected function parentShouldKeepPivot(): bool
    {
        $parent = $this->getParent();

        if (method_exists($parent, 'shouldKeepPivot')) {
            return $parent->shouldKeepPivot($this->getRelationName());
        }

        return true;
    }

    /**
     * Keep pivot data before detaching.
     */
    protected function keepPivotData(mixed $ids = null): void
    {
        $parent = $this->getParent();

        if (! method_exists($parent, 'getPivotDataToKeep') || ! method_exists($parent, 'storeDeletedPivots')) {
            return;
        }

        $pivotData = $parent->getPivotDataToKeep($this, $ids);

        if ($pivotData->isNotEmpty()) {
            $parent->storeDeletedPivots($this, $pivotData);
        }
    }

    /**
     * Keep pivot data for records that will be removed during sync.
     */
    protected function keepPivotDataForSync(mixed $ids): void
    {
        $parent = $this->getParent();

        if (! method_exists($parent, 'getPivotDataToKeep') || ! method_exists($parent, 'storeDeletedPivots') || ! method_exists($parent, 'normalizePivotIds')) {
            return;
        }

        // Get current related IDs
        $currentIds = $this->allRelatedIds()->all();

        // Normalize the IDs to sync
        $idsToSync = array_keys($parent->normalizePivotIds($ids));

        // Find IDs that will be removed. array_diff() preserves the keys of the
        // first array, so the result must be re-indexed with array_values():
        // otherwise the leftover numeric offsets (e.g. [14 => '01k...']) are later
        // mistaken for the related keys themselves and bound to the query, which
        // blows up on PostgreSQL with
        // "operator does not exist: character = integer".
        $idsToRemove = array_values(array_diff($currentIds, $idsToSync));

        if (empty($idsToRemove)) {
            return;
        }

        $pivotData = $parent->getPivotDataToKeep($this, $idsToRemove);

        if ($pivotData->isNotEmpty()) {
            $parent->storeDeletedPivots($this, $pivotData);
        }
    }
}

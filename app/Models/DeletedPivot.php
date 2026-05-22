<?php

namespace App\Models;

use Carbon\Carbon;
use Closure;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $pivot_table
 * @property string $parent_model
 * @property string $parent_key
 * @property string $related_model
 * @property string $related_key
 * @property array|null $pivot_values
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class DeletedPivot extends Model
{
    use MassPrunable;

    protected $table = 'deleted_pivots';

    protected $guarded = [];

    protected $casts = [
        'pivot_values' => 'array',
    ];

    /**
     * Get the prunable model query.
     * Deletes records older than 3 months.
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<=', now()->subMonths(3));
    }

    /**
     * Restore a deleted pivot relationship.
     */
    public function restore(?Closure $beforeRestoring = null): bool
    {
        DB::beginTransaction();

        try {
            $data = $this->buildRestoreData();

            if ($beforeRestoring) {
                $data = $beforeRestoring($data, $this) ?? $data;
            }

            DB::table($this->pivot_table)->insert($data);

            $this->delete();

            DB::commit();

            return true;
        } catch (Exception $exception) {
            DB::rollBack();

            throw $exception;
        }
    }

    /**
     * Build the data array for restoring the pivot record.
     */
    protected function buildRestoreData(): array
    {
        $parentForeignKey = $this->guessParentForeignKey();
        $relatedForeignKey = $this->guessRelatedForeignKey();

        $data = [
            $parentForeignKey => $this->parent_key,
            $relatedForeignKey => $this->related_key,
        ];

        if ($this->pivot_values) {
            $data = array_merge($data, $this->pivot_values);
        }

        return $data;
    }

    /**
     * Guess the parent foreign key name from the parent model.
     */
    protected function guessParentForeignKey(): string
    {
        $parentClass = Relation::getMorphedModel($this->parent_model) ?? $this->parent_model;

        if (class_exists($parentClass)) {
            $model = new $parentClass;
            return $model->getForeignKey();
        }

        return strtolower(class_basename($this->parent_model)) . '_id';
    }

    /**
     * Guess the related foreign key name from the related model.
     */
    protected function guessRelatedForeignKey(): string
    {
        $relatedClass = Relation::getMorphedModel($this->related_model) ?? $this->related_model;

        if (class_exists($relatedClass)) {
            $model = new $relatedClass;
            return $model->getForeignKey();
        }

        return strtolower(class_basename($this->related_model)) . '_id';
    }

    /**
     * Scope to filter by pivot table.
     */
    public function scopeForPivotTable(Builder $query, string $table): Builder
    {
        return $query->where('pivot_table', $table);
    }

    /**
     * Scope to filter by parent model.
     */
    public function scopeForParentModel(Builder $query, string $model): Builder
    {
        return $query->where('parent_model', $model);
    }

    /**
     * Scope to filter by parent key.
     */
    public function scopeForParentKey(Builder $query, string $key): Builder
    {
        return $query->where('parent_key', $key);
    }

    /**
     * Scope to get records that should be pruned (older than 3 months).
     */
    public function scopeOlderThanThreeMonths(Builder $query): Builder
    {
        return $query->where('created_at', '<=', now()->subMonths(3));
    }
}

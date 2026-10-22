<?php

namespace App\Services;

use App\Models\Company;
use App\Models\DeletedPivot;
use App\Models\Outlet;
use App\Models\PosDevice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Spatie\DeletedModels\Models\DeletedModel;
use Throwable;

/**
 * Brings a deleted outlet back from the `deleted_models` / `deleted_pivots` records.
 *
 * Only what OutletObserver::deleting() removes one model at a time is recorded there: the
 * outlet itself, its POS devices and its detached many-to-many links. Everything it removes
 * with a bulk query (receipts, sales, shifts, pages, order options, printer settings, ...)
 * fires no model events, so it was never recorded and cannot be restored from here.
 */
class OutletRestoreService
{
    /**
     * The observer records the outlet's children moments before the outlet's own row, in the
     * same request. Anything older was deleted separately and is not part of the outlet delete.
     */
    private const RELATED_WINDOW_MINUTES = 5;

    /**
     * @return array{pos_devices: int, relationships: int}
     */
    public function preview(DeletedModel $deletedOutlet): array
    {
        return [
            'pos_devices' => $this->deletedPosDevices($deletedOutlet)->count(),
            'relationships' => $this->deletedRelationships($deletedOutlet)->count(),
        ];
    }

    /**
     * The outlet must restore or nothing does. POS devices and relationships are best effort,
     * because a link to a record that has since been deleted cannot come back.
     *
     * @return array{pos_devices: int, relationships: int, skipped: list<string>}
     *
     * @throws RuntimeException when the outlet cannot be restored
     */
    public function restore(DeletedModel $deletedOutlet): array
    {
        $this->assertRestorable($deletedOutlet);

        return DB::transaction(function () use ($deletedOutlet) {
            // Look these up first: they are anchored on the outlet's deleted_models row, which
            // restoring the outlet removes.
            $posDevices = $this->deletedPosDevices($deletedOutlet)->get();
            $relationships = $this->deletedRelationships($deletedOutlet)->get();

            $deletedOutlet->restore($this->prepareForInsert(...));

            $restoredPosDevices = 0;
            $skipped = [];

            foreach ($posDevices as $deletedPosDevice) {
                try {
                    $deletedPosDevice->restore($this->prepareForInsert(...));
                    $restoredPosDevices++;
                } catch (Throwable $e) {
                    Log::warning('Could not restore POS device while restoring outlet', [
                        'outlet_id' => $deletedOutlet->key,
                        'pos_device_id' => $deletedPosDevice->key,
                        'error' => $e->getPrevious()?->getMessage() ?? $e->getMessage(),
                    ]);

                    $skipped[] = 'POS device "'.$deletedPosDevice->value('name').'"';
                }
            }

            $restoredRelationships = 0;
            $skippedRelationships = [];

            foreach ($relationships as $relationship) {
                try {
                    $relationship->restore($this->touchPivot(...));
                    $restoredRelationships++;
                } catch (Throwable $e) {
                    Log::warning('Could not restore outlet relationship', [
                        'outlet_id' => $deletedOutlet->key,
                        'pivot_table' => $relationship->pivot_table,
                        'related_key' => $relationship->related_key,
                        'error' => $e->getMessage(),
                    ]);

                    $skippedRelationships[$relationship->pivot_table] = ($skippedRelationships[$relationship->pivot_table] ?? 0) + 1;
                }
            }

            foreach ($skippedRelationships as $table => $count) {
                $skipped[] = $count.' link(s) in "'.$table.'" (the linked record may have been deleted since)';
            }

            return [
                'pos_devices' => $restoredPosDevices,
                'relationships' => $restoredRelationships,
                'skipped' => $skipped,
            ];
        });
    }

    private function assertRestorable(DeletedModel $deletedOutlet): void
    {
        if (Outlet::withoutGlobalScopes()->whereKey($deletedOutlet->key)->exists()) {
            throw new RuntimeException('This outlet already exists, so there is nothing to restore.');
        }

        $companyId = $deletedOutlet->value('company_id');

        if ($companyId) {
            $company = Company::withoutGlobalScopes()->find($companyId);

            if (! $company) {
                throw new RuntimeException('The company this outlet belonged to no longer exists. Restore the company first.');
            }

            app(CompanyCapacityService::class)->assertCanRestore(
                $company,
                outlets: 1,
                posDevices: $this->deletedPosDevices($deletedOutlet)->count(),
            );
        }
    }

    private function deletedPosDevices(DeletedModel $deletedOutlet): Builder
    {
        return $this->deletedWithOutlet(
            DeletedModel::query()
                ->where('model', (new PosDevice)->getMorphClass())
                ->where('values->outlet_id', $deletedOutlet->key),
            $deletedOutlet,
        );
    }

    private function deletedRelationships(DeletedModel $deletedOutlet): Builder
    {
        return $this->deletedWithOutlet(
            DeletedPivot::query()
                ->where('parent_model', (new Outlet)->getMorphClass())
                ->where('parent_key', $deletedOutlet->key),
            $deletedOutlet,
        );
    }

    private function deletedWithOutlet(Builder $query, DeletedModel $deletedOutlet): Builder
    {
        return $query->whereBetween('created_at', [
            $deletedOutlet->created_at->copy()->subMinutes(self::RELATED_WINDOW_MINUTES),
            $deletedOutlet->created_at,
        ]);
    }

    private function prepareForInsert(Model $model): void
    {
        // The snapshot includes $appends accessors (e.g. Outlet::full_address), which are not columns.
        $columns = Schema::getColumnListing($model->getTable());

        foreach (array_diff(array_keys($model->getAttributes()), $columns) as $attribute) {
            $model->offsetUnset($attribute);
        }

        // POS devices pull changes by updated_at, so the restored row has to look new to them.
        if ($model->usesTimestamps()) {
            $model->setAttribute($model->getUpdatedAtColumn(), now());
        }
    }

    private function touchPivot(array $data): array
    {
        if (array_key_exists('updated_at', $data)) {
            $data['updated_at'] = now();
        }

        return $data;
    }
}

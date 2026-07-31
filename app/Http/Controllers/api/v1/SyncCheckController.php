<?php

namespace App\Http\Controllers\api\v1;

use Exception;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Relations\Pivot;

class SyncCheckController extends Controller
{
    /**
     * Check which models have been updated since their respective last sync times
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function checkChanges(Request $request)
    {
        try {
            $trackedModels = Config::get('data-sync.tracked_models', []);
            $modelsWithChanges = [];
            $errors = [];

            // Phase 1: validate inputs and resolve table names — no DB queries yet
            $queryTargets = []; // [shortName => [table, lastSyncAt]]

            foreach ($trackedModels as $modelClass) {
                $shortName = class_basename($modelClass);

                if (!$request->has($shortName)) {
                    $errors[] = "Last sync timestamp not provided for model {$shortName}";
                    continue;
                }

                $timestamp = $request->input($shortName);
                try {
                    $lastSyncAt = CarbonImmutable::createFromFormat('Y-m-d\TH:i:s\Z', $timestamp, config('app.timezone'));
                } catch (Exception $e) {
                    $errors[] = "Invalid timestamp format for {$shortName}: {$timestamp}";
                    continue;
                }

                if (!class_exists($modelClass)) {
                    $errors[] = "Model class not found: {$shortName}";
                    continue;
                }

                // Year <= 2001 means never synced — mark without a DB query
                if ($lastSyncAt->year <= 2001) {
                    $modelsWithChanges[] = $shortName;
                    continue;
                }

                $table = (new $modelClass)->getTable();
                $queryTargets[$shortName] = ['table' => $table, 'lastSyncAt' => $lastSyncAt];
            }

            // Phase 2: single UNION ALL query to check all remaining models at once
            if (!empty($queryTargets)) {
                $subQueries = [];
                $bindings   = [];

                foreach ($queryTargets as $shortName => $target) {
                    $table       = $target['table'];
                    $lastSyncAt  = $target['lastSyncAt'];
                    $subQueries[] = "(SELECT ? AS model FROM `{$table}` WHERE updated_at > ? LIMIT 1)";
                    $bindings[]  = $shortName;
                    $bindings[]  = $lastSyncAt->toDateTimeString();
                }

                $sql     = implode(' UNION ALL ', $subQueries);
                $results = DB::select($sql, $bindings);

                foreach ($results as $row) {
                    $modelsWithChanges[] = $row->model;
                }
            }

            $changesDetected = !empty($modelsWithChanges);

            $data = [
                'changes_detected' => $changesDetected,
                'models_to_sync'   => $modelsWithChanges,
                'last_check_at'    => now()->toIso8601String(),
            ];

            return $this->return_api(
                isSuccess: true,
                statusCode: 200,
                message: $changesDetected ? 'Changes detected in models' : 'No changes detected',
                data: $data,
                error: !empty($errors) ? $errors : null
            );
        } catch (Exception $e) {
            $message = $e->getMessage() ?: sprintf('Unexpected error (%s, code: %d)', get_class($e), $e->getCode());
            Log::error("SyncCheckController@checkChanges failed: {$message}", [
                'exception' => get_class($e),
                'code'      => $e->getCode(),
                'file'      => $e->getFile(),
                'line'      => $e->getLine(),
            ]);

            return $this->return_api(
                isSuccess: false,
                statusCode: 500,
                message: $message,
                data: null,
                error: null
            );
        }
    }
}

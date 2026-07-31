<?php

namespace App\Http\Controllers\api\v1;

use Exception;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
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

            // Check each tracked model with its provided last sync timestamp
            foreach ($trackedModels as $modelClass) {
                $shortName = class_basename($modelClass);

                // Check if lastSyncAt timestamp is provided for this model
                if (!$request->has($shortName)) {
                    $errors[] = "Last sync timestamp not provided for model {$shortName}";
                    continue;
                }

                // Validate the timestamp format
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

                try {
                    // // Check if model extends Pivot - if so, always include it
                    // $isPivotModel = is_subclass_of($modelClass, Pivot::class);

                    // if ($isPivotModel && !in_array($shortName, $modelsWithChanges)) {
                    //     $modelsWithChanges[] = $shortName;
                    //     continue; // Skip further checks for pivot models
                    // }

                    // Count records updated since last sync for this model
                    $changedCount = $modelClass::where('updated_at', '>', $lastSyncAt)->count();

                    if ($changedCount > 0 && !in_array($shortName, $modelsWithChanges)) {
                        $modelsWithChanges[] = $shortName;
                    }

                    // If lastsyncat is less than year 2001, then add it to modelWithChanges array
                    if ($lastSyncAt->year <= 2001 && !in_array($shortName, $modelsWithChanges)) {
                        $modelsWithChanges[] = $shortName;
                    }
                } catch (Exception $e) {
                    Log::warning("Error checking model {$modelClass}: " . $e->getMessage());
                    $errors[] = "Error checking {$shortName}: " . $e->getMessage();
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

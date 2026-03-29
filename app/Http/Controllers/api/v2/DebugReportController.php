<?php

namespace App\Http\Controllers\api\v2;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDebugReportRequest;
use App\Models\DebugReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DebugReportController extends Controller
{
    /**
     * Store a new debug report from mobile app
     */
    public function store(StoreDebugReportRequest $request): JsonResponse
    {
        try {
            $reportData = $request->getReportData();

            // Store the log file
            $logFile = $request->file('log_file');
            $fileName = $this->generateUniqueFileName($reportData);
            $filePath = $logFile->storeAs('debug-reports', $fileName, 'debug_report');

            // Create the debug report record
            $debugReport = DebugReport::create([
                'user_id' => $reportData['user_id'] ?? Auth::id(),
                'user_name' => $reportData['user_name'] ?? Auth::user()?->name,
                'device_id' => $reportData['device_id'] ?? null,
                'outlet_id' => $reportData['outlet_id'] ?? null,
                'issue_description' => $reportData['issue_description'],
                'app_version' => $reportData['app_version'] ?? null,
                'platform' => $reportData['platform'] ?? null,
                'platform_version' => $reportData['platform_version'] ?? null,
                'started_at' => $reportData['started_at'] ?? null,
                'ended_at' => $reportData['ended_at'] ?? null,
                'log_count' => $reportData['log_count'] ?? 0,
                'log_file_path' => $filePath,
                'log_file_size' => $logFile->getSize(),
                'status' => 'pending',
                'metadata' => $this->extractMetadata($reportData),
            ]);

            // Optional: Trigger notification to admin/dev team
            // You can implement this using Laravel Notifications or Filament Notifications

            return $this->return_api(
                true,
                Response::HTTP_CREATED,
                'Debug report submitted successfully',
                [
                    'report_id' => $debugReport->id,
                    'status' => $debugReport->status,
                ],
                null
            );
        } catch (\Exception $e) {
            Log::error('Failed to store debug report', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->return_api(
                false,
                Response::HTTP_INTERNAL_SERVER_ERROR,
                'Failed to submit debug report. Please try again.',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }

    /**
     * Generate unique file name for log file
     */
    private function generateUniqueFileName(array $reportData): string
    {
        $timestamp = now()->format('Y-m-d_His');
        $deviceId = $reportData['device_id'] ?? 'unknown';
        $userId = $reportData['user_id'] ?? 'guest';

        return sprintf(
            'debug_%s_device_%s_user_%s.txt',
            $timestamp,
            $deviceId,
            $userId
        );
    }

    /**
     * Extract additional metadata from report data
     */
    private function extractMetadata(array $reportData): array
    {
        // Extract any additional fields not mapped to columns
        $excludedKeys = [
            'issue_description',
            'user_id',
            'user_name',
            'device_id',
            'outlet_id',
            'app_version',
            'platform',
            'platform_version',
            'started_at',
            'ended_at',
            'log_count'
        ];

        $metadata = [];
        foreach ($reportData as $key => $value) {
            if (!in_array($key, $excludedKeys)) {
                $metadata[$key] = $value;
            }
        }

        return $metadata;
    }
}

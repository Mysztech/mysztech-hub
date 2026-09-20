<?php

namespace App\Http\Controllers\api\v2;

use App\Http\Controllers\Controller;
use App\Jobs\CleanupCompanyDataJob;
use App\Models\Staff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DataCleanupController extends Controller
{
    /**
     * Queue the corrupted-data cleanup for the authenticated user's company.
     * Returns immediately; each artisan command is its own queued job.
     */
    public function run(Request $request): JsonResponse
    {
        $user = $request->user();

        // Global scopes are skipped so a scoped staff lookup can't hide the row.
        $staff = $user?->staff()->withoutGlobalScopes()->first();

        if (! $staff instanceof Staff || ! $staff->company_id) {
            return $this->return_api(
                false,
                Response::HTTP_FORBIDDEN,
                'Your account is not linked to a company.',
                null,
                null
            );
        }

        CleanupCompanyDataJob::dispatchForCompany((string) $staff->company_id);

        return $this->return_api(
            true,
            Response::HTTP_ACCEPTED,
            'Data cleanup queued. It will run in the background.',
            ['company_id' => $staff->company_id],
            null
        );
    }
}

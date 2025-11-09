<?php

namespace App\Http\Controllers\api\v1;

use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\v1\PendingChangeSyncRequest;
use App\Services\PendingChangesService;

class PendingChangesController extends Controller
{
    protected PendingChangesService $pendingChangesService;

    public function __construct(PendingChangesService $pendingChangesService)
    {
        $this->pendingChangesService = $pendingChangesService;
    }

    /**
     * Process pending changes from mobile app
     *
     * @param PendingChangeSyncRequest $request
     * @return JsonResponse
     */
    public function sync(PendingChangeSyncRequest $request)
    {
        // You can configure the service with hooks before processing
        $this->pendingChangesService
            ->setSuccessMessage('Changes synchronized successfully')
            ->beforeProcess(function ($changes) {
                // Custom logic before processing changes
                // For example, logging or validation
            })
            ->afterProcess(function ($changes) {
                // Custom logic after processing changes
                // For example, sending notifications
            });

        // Process the changes
        return $this->pendingChangesService->processPendingChanges($request);
    }
}

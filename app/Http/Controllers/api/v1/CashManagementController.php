<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\CashManagement;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\CashManagementResource;
use Illuminate\Http\Response;

class CashManagementController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);  // Default limit to 1000 records
        $lastSyncAt = request()->header('last-sync-at');

        try {
            $cashManagements = CashManagement::query();  // Fetching all records

            if ($lastSyncAt) {
                $cashManagements->where('updated_at', '>', $lastSyncAt);
            }

            $data = $cashManagements->paginate($take);

            // Return paginated response using ApiPaginatorTrait and CashManagementResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                CashManagementResource::collection($data),
                null,
                $this->apiPaginator($data)
            );
            
        } catch (Throwable $th) {
            // Error handling
            return $this->return_api(
                false,
                Response::HTTP_INTERNAL_SERVER_ERROR,
                $th->getMessage(),
                null,
                null
            );
        }
    }

    public function show($id)
    {
        try {
            $cashManagement = CashManagement::find($id);

            if (!$cashManagement) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Cash management not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new CashManagementResource($cashManagement), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

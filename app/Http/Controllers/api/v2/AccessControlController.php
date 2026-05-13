<?php

namespace App\Http\Controllers\api\v2;

use Throwable;
use App\Http\Controllers\Controller;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\AccessControlResource;
use App\Models\AccessControl;
use Illuminate\Http\Response;

class AccessControlController extends Controller
{
    use ApiPaginatorTrait;

    /**
     * Get list of access controls with pagination
     */
    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');

        try {
            $query = AccessControl::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            $data = $query->paginate($take);
            return $this->return_paginated_api(true, Response::HTTP_OK, null, AccessControlResource::collection($data), null, $this->apiPaginator($data));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    /**
     * Get a single access control by ID
     */
    public function show($id)
    {
        try {
            $model = AccessControl::find($id);

            if (!$model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Access control not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new AccessControlResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    /**
     * Get access control by company ID
     */
    public function showByCompany($companyId)
    {
        try {
            $model = AccessControl::where('company_id', $companyId)->first();

            if (!$model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Access control not found for this company', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new AccessControlResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

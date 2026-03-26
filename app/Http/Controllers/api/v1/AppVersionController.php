<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\AppVersion;
use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\AppVersionResource;

class AppVersionController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);  // Default limit to 10 records
        $lastSyncAt = request()->header('last-sync-at');

        try {

            $appVersions = AppVersion::query();

            if ($lastSyncAt) {
                $appVersions->where('updated_at', '>', $lastSyncAt);
            }

            $data = $appVersions->paginate($take);
            // Return paginated response using ApiPaginatorTrait and AppVersionResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                AppVersionResource::collection($data),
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
            $appVersion = AppVersion::find($id);

            if (!$appVersion) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'App version not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new AppVersionResource($appVersion), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

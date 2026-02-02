<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\PosDeviceResource;
use App\Models\PosDevice;
use Illuminate\Http\Response;

class PosDeviceController extends Controller
{
    use ApiPaginatorTrait;
    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');

        try {

            $query = PosDevice::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            $data = PosDevice::paginate($take);

            return $this->return_paginated_api(true, Response::HTTP_OK, null, PosDeviceResource::collection($data), null, $this->apiPaginator($data));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $model = PosDevice::find($id);

            if (!$model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'PosDevice not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new PosDeviceResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

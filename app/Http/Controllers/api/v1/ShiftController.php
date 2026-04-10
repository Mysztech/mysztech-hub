<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\ShiftResource;
use App\Models\Shift;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ShiftController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        // Check pos device id from the header
        $posDeviceId = request()->header('pos-device-id');
        $lastSyncAt = request()->header('last-sync-at');

        if (!$posDeviceId) {
            return $this->return_api(false, Response::HTTP_UNPROCESSABLE_ENTITY, __('Invalid POS Device ID'), null, null);
        }

        $take = request()->get('take', 10);

        try {
            // Initialize the query
            // $query = Shift::query()->activeShift()->where('pos_device_id', $posDeviceId);
            $query = Shift::query()->where('pos_device_id', $posDeviceId);

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            // Paginate the results
            $data = $query->orderByDesc('created_at')->limit(1000)->paginate($take);

            // Return paginated response using ApiPaginatorTrait and ShiftResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                ShiftResource::collection($data),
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
            $shift = Shift::find($id);

            if (!$shift) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Shift not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new ShiftResource($shift), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

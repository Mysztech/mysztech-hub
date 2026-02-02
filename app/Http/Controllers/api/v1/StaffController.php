<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\Staff;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\StaffResource;

class StaffController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');

        try {
            // Start the query
            $query = Staff::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            // Paginate the results
            $data = $query->paginate($take);

            // Return paginated response using StaffResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                StaffResource::collection($data),
                null,
                $this->apiPaginator($data)
            );
        } catch (Throwable $th) {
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
            $staff = Staff::find($id);

            if (!$staff) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Staff not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new StaffResource($staff), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

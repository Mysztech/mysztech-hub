<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\Table;
use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\TableResource;


class TableController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);  // Default limit to 10000 records
        $lastSyncAt = request()->header('last-sync-at');

        try {
            $query = Table::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            $data = $query->paginate($take);
            // Return paginated response using ApiPaginatorTrait and TableResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                TableResource::collection($data),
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
            $table = Table::find($id);

            if (!$table) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Table not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new TableResource($table), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function beforeSync() {}

    public function afterSync() {}
}

<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\TableSection;
use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\TableSectionResource;


class TableSectionController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);  // Default limit to 10000 records
        $lastSyncAt = request()->header('last-sync-at');

        try {
            $query = TableSection::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            $data = $query->paginate($take);
            // Return paginated response using ApiPaginatorTrait and TableSectionResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                TableSectionResource::collection($data),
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
            $tableSection = TableSection::find($id);

            if (!$tableSection) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Table section not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new TableSectionResource($tableSection), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function beforeSync() {}

    public function afterSync() {}
}

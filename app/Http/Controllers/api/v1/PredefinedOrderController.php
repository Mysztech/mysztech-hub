<?php

namespace App\Http\Controllers\api\v1;

use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\PredefinedOrderResource;
use App\Models\PredefinedOrder;
use Illuminate\Http\Response;
use Throwable;

class PredefinedOrderController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $search = request()->get('search', '');
        $lastSyncAt = request()->header('last-sync-at');

        try {
            // Start the query
            $query = PredefinedOrder::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            if ($search !== '') {
                $query->where('remarks', 'LIKE', '%'.$search.'%');
            }

            // Paginate the results
            $data = $query->paginate($take);

            // Return paginated response using PredefinedOrderResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                PredefinedOrderResource::collection($data),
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
            $model = PredefinedOrder::find($id);

            if (! $model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'PredefinedOrder not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new PredefinedOrderResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function beforeSync() {}

    public function afterSync() {}
}

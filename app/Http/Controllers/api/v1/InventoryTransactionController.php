<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\DiscountResource;
use App\Http\Resources\v1\InventoryTransactionResource;
use App\Models\Discount;
use App\Models\InventoryTransaction;
use Illuminate\Http\Request;

use Illuminate\Http\Response;

class InventoryTransactionController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');
        // $outletId = request()->get('outlet', null);

        try {

            // Paginate the results (empty result)
            $data = InventoryTransaction::whereRaw('1 = 0')->paginate($take);

            // Return paginated response using ApiPaginatorTrait and DiscountResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                InventoryTransactionResource::collection($data),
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
            $model = InventoryTransaction::find($id);

            if (!$model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'InventoryTransaction not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new InventoryTransactionResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

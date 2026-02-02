<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\SaleItem;
use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\SaleItemResource;

class SaleItemController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');

        try {

            $query = SaleItem::query();

            // Sync filter
            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            // ALWAYS: Return only items whose parent sale has charged_at = null
            $query->whereHas('sale', function ($q) {
                $q->whereNull('charged_at');
            });

            // Ensure Sale exists
            $data = $query->whereHas('sale')->paginate($take);

            return $this->return_paginated_api(true, Response::HTTP_OK, null, SaleItemResource::collection($data), null, $this->apiPaginator($data));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $model = SaleItem::find($id);

            if (!$model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'SaleItem not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new SaleItemResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

<?php

namespace App\Http\Controllers\api\v1;

use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\ItemOutletPriceResource;
use App\Models\ItemOutletPrice;
use Illuminate\Http\Response;
use Throwable;

class ItemOutletPriceController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');

        try {
            $query = ItemOutletPrice::query();

            if ($lastSyncAt) {
                $query->withTrashed()->where('updated_at', '>', $lastSyncAt);
            }

            $data = $query->paginate($take);

            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                ItemOutletPriceResource::collection($data),
                null,
                $this->apiPaginator($data)
            );
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show(string $id)
    {
        try {
            $model = ItemOutletPrice::find($id);

            if (! $model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Item outlet price not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new ItemOutletPriceResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

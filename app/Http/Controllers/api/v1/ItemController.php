<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\ItemResource;
use App\Models\Item;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ItemController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');
        // $outlet = request()->get('outlet', null);

        // if ($outlet == null) {
        //     return $this->return_api(false, Response::HTTP_UNPROCESSABLE_ENTITY, 'Param [outlet] is required', null, null);
        // }

        try {
            $query = Item::query()
                ->select('items.*')
                ->distinct()
                ->orderBy('items.id');
            
            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }
            
            $data = $query->paginate($take);

            return $this->return_paginated_api(true, Response::HTTP_OK, null, ItemResource::collection($data), null, $this->apiPaginator($data));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $model = Item::find($id);

            if (!$model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Item not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new ItemResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

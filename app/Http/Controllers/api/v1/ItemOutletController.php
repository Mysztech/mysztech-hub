<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\ItemOutletResource;
use App\Models\ItemOutlet;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ItemOutletController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        // $lastSyncAt = request()->header('last-sync-at');
 
        try {
            $query = ItemOutlet::query();
            
            // if ($lastSyncAt) {
            //     $query->where('updated_at', '>', $lastSyncAt);
            // }
            
            $data = $query->paginate($take);

            return $this->return_paginated_api(true, Response::HTTP_OK, null, ItemOutletResource::collection($data), null, $this->apiPaginator($data));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $model = ItemOutlet::find($id);

            if (!$model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'ItemOutlet not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new ItemOutletResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\ItemTaxResource;
use App\Http\Resources\v1\OrderOptionTaxResource;
use App\Models\ItemTax;
use App\Models\OrderOptionTax;

class OrderOptionTaxController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        // $lastSyncAt = request()->header('last-sync-at');

        try {
            $query = OrderOptionTax::whereHas('orderOption')
                ->whereHas('tax');
                
            // if ($lastSyncAt) {
            //     $query->where('updated_at', '>', $lastSyncAt);
            // }
            
            $data = $query->paginate($take);

            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                OrderOptionTaxResource::collection($data),
                null,
                $this->apiPaginator($data)
            );
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $model = OrderOptionTax::find($id);

            if (!$model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'OrderOptionTax not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new OrderOptionTaxResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

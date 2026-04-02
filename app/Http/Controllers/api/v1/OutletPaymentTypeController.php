<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\OutletPaymentTypeResource;
use App\Http\Resources\v1\OutletTaxResource;
use App\Models\OutletPaymentType;
use App\Models\OutletTax;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OutletPaymentTypeController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);  // Default limit to 1000 records
        // $lastSyncAt = request()->header('last-sync-at');

        $query = OutletPaymentType::query()
            ->whereHas('outlet')
            ->whereHas('paymentType');
            
        try {
            // if ($lastSyncAt) {
            //     $query->where('updated_at', '>', $lastSyncAt);
            // }

            $data = $query->paginate($take);

            // Return paginated response using ApiPaginatorTrait and DiscountItemResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                OutletPaymentTypeResource::collection($data),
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
            $model = OutletPaymentType::find($id);

            if (!$model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'OutletPaymentType not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new OutletPaymentTypeResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

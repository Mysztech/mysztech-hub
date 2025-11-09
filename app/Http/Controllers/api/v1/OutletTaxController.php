<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\OutletTaxResource;
use App\Models\OutletTax;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OutletTaxController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);  // Default limit to 1000 records
        $lastSyncAt = request()->header('last-sync-at');

        $query = OutletTax::query()
            ->whereHas('outlet')
            ->whereHas('tax');  // Fetching all discount items

        try {

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            $data = $query->paginate($take);

            // Return paginated response using ApiPaginatorTrait and DiscountItemResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                OutletTaxResource::collection($data),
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
}

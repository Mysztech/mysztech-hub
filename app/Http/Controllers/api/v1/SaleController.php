<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\Sale;
use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\SaleResource;

class SaleController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');
        // $chargedAt = request()->header('charged-at', true);

        try {
            // Start the query
            $query = Sale::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }
            
           $query->whereNull('charged_at');

            // if (!$chargedAt  || $chargedAt === "false") {
            //     $query->whereNull('charged_at');
            // }

            // Paginate the results
            $data = $query->paginate($take);

            // Return paginated response using SaleResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                SaleResource::collection($data),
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
            $sale = Sale::find($id);

            if (!$sale) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Sale not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new SaleResource($sale), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

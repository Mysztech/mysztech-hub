<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\DiscountResource;
use App\Models\Discount;
use Illuminate\Http\Request;

use Illuminate\Http\Response;

class DiscountController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');
        // $outletId = request()->get('outlet', null);

        try {
            // Initialize the query
            $query = Discount::query();

            // // Apply filter if outletId is provided
            // if ($outletId) {
            //     $query->whereHas('outlets', fn($q) => $q->where('outlets.id', $outletId));
            // }

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            // Paginate the results
            $data = $query->paginate($take);

            // Return paginated response using ApiPaginatorTrait and DiscountResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                DiscountResource::collection($data),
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
            $discount = Discount::find($id);

            if (!$discount) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Discount not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new DiscountResource($discount), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

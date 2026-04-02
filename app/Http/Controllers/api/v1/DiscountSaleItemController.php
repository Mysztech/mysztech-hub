<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\DiscountSaleItem;

use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\DiscountSaleItemResource;

class DiscountSaleItemController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);  // Default limit to 1000 records
        // $lastSyncAt = request()->header('last-sync-at');
        $discountSaleItems = DiscountSaleItem::query()
            ->whereHas('discount')
            ->whereHas('saleItem');  // Fetching all discount sale items

        try {
            // if ($lastSyncAt) {
            //     $discountSaleItems->where('updated_at', '>', $lastSyncAt);
            // }

            $data = $discountSaleItems->paginate($take);

            // Return paginated response using ApiPaginatorTrait and DiscountSaleItemResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                DiscountSaleItemResource::collection($data),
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
            $discountSaleItem = DiscountSaleItem::find($id);

            if (!$discountSaleItem) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Discount sale item not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new DiscountSaleItemResource($discountSaleItem), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

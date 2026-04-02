<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\DiscountItem;

use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\DiscountItemResource;

class DiscountItemController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);  // Default limit to 1000 records
        // $lastSyncAt = request()->header('last-sync-at');
        $discountItems = DiscountItem::query()
            ->whereHas('discount')
            ->whereHas('item');  // Fetching all discount items

        try {
            // if ($lastSyncAt) {
            //     $discountItems->where('updated_at', '>', $lastSyncAt);
            // }
            
            $data = $discountItems->paginate($take);

            // Return paginated response using ApiPaginatorTrait and DiscountItemResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                DiscountItemResource::collection($data),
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
            $discountItem = DiscountItem::find($id);

            if (!$discountItem) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Discount item not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new DiscountItemResource($discountItem), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

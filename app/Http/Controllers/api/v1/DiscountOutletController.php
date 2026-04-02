<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\DiscountOutletResource;
use App\Models\DiscountOutlet;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DiscountOutletController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);  // Default limit to 1000 records
        // $lastSyncAt = request()->header('last-sync-at');
        $discountItems = DiscountOutlet::query()
            ->whereHas('discount')
            ->whereHas('outlet');  // Fetching all discount items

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
                DiscountOutletResource::collection($data),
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
            $discountOutlet = DiscountOutlet::find($id);

            if (!$discountOutlet) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Discount outlet not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new DiscountOutletResource($discountOutlet), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

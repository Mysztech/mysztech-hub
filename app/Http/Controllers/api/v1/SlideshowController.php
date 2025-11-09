<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\SlideshowResource;
use App\Models\Slideshow;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SlideshowController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');
        // $outletId = request()->get('outlet', null); // Get the outlet_id parameter

        try {
            // Start the query
            $query = Slideshow::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }
            
            // Paginate the results
            $data = $query->paginate($take);

            // Return paginated response using SaleResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                SlideshowResource::collection($data),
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
}

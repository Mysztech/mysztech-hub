<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\SaleItem;
use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\SaleItemResource;

class SaleItemController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');
        $chargedAt = request()->header('charged-at', true);

        try {

            $query = SaleItem::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }
            if (!$chargedAt || $chargedAt = "false") {
                $query->whereHas('sale', fn($p0) =>  $p0->whereNull('charged_at'));
            }

            $data = $query->whereHas('sale')->paginate($take);

            return $this->return_paginated_api(true, Response::HTTP_OK, null, SaleItemResource::collection($data), null, $this->apiPaginator($data));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

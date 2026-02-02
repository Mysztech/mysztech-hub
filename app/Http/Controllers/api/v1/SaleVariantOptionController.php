<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\SaleVariantOption;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\SaleVariantOptionResource;

class SaleVariantOptionController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');

        try {
            $query = SaleVariantOption::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            $data = $query->whereHas('variantOption')->paginate($take);

            return $this->return_paginated_api(true, Response::HTTP_OK, null, SaleVariantOptionResource::collection($data), null, $this->apiPaginator($data));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $saleVariantOption = SaleVariantOption::find($id);

            if (!$saleVariantOption) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Sale variant option not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new SaleVariantOptionResource($saleVariantOption), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

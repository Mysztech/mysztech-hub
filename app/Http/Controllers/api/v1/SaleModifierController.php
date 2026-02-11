<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\SaleModifier;
use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\SaleModifierResource;

class SaleModifierController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');

        try {
            $query = SaleModifier::query();

            // last-sync filter
            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            // Always filter by charged_at = NULL using relation chain:
            // SaleModifier -> SaleItem -> Sale
            $query->whereHas('saleItem', function ($saleItemQuery) {
                $saleItemQuery->whereHas('sale', function ($saleQuery) {
                    $saleQuery->whereNull('charged_at');
                });
            });

            // Ensure relationships exist
            $data = $query
                ->whereHas('saleItem')
                ->whereHas('modifier')
                ->paginate($take);

            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                SaleModifierResource::collection($data),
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
            $saleModifier = SaleModifier::find($id);

            if (!$saleModifier) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Sale modifier not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new SaleModifierResource($saleModifier), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

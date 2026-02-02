<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\SaleModifierOption;
use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\SaleModifierOptionResource;

class SaleModifierOptionController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');

        try {
            $query = SaleModifierOption::query();

            // Sync filter
            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            // ALWAYS filter using relationship chain:
            // SaleModifierOption → SaleModifier → SaleItem → Sale → charged_at = NULL
            $query->whereHas('saleModifier', function ($sm) {
                $sm->whereHas('saleItem', function ($si) {
                    $si->whereHas('sale', function ($sale) {
                        $sale->whereNull('charged_at');
                    });
                });
            });

            // Ensure base relationships exist
            $data = $query
                ->whereHas('saleModifier')
                ->whereHas('modifierOption')
                ->paginate($take);

            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                SaleModifierOptionResource::collection($data),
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
            $saleModifierOption = SaleModifierOption::find($id);

            if (!$saleModifierOption) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Sale modifier option not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new SaleModifierOptionResource($saleModifierOption), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

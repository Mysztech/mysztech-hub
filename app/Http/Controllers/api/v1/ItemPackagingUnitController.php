<?php

namespace App\Http\Controllers\api\v1;

use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\ItemPackagingUnitResource;
use App\Models\ItemPackagingUnit;
use Illuminate\Http\Response;
use Throwable;

class ItemPackagingUnitController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        try {
            $data = ItemPackagingUnit::query()
                ->whereHas('item')
                ->whereHas('unitItem')
                ->paginate(request()->get('take', 10));

            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                ItemPackagingUnitResource::collection($data),
                null,
                $this->apiPaginator($data),
            );
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

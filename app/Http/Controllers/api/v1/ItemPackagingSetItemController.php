<?php

namespace App\Http\Controllers\api\v1;

use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\ItemPackagingSetItemResource;
use App\Models\ItemPackagingSetItem;
use Illuminate\Http\Response;
use Throwable;

class ItemPackagingSetItemController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        try {
            $data = ItemPackagingSetItem::query()
                ->whereHas('packagingSet.item')
                ->whereHas('unitItem')
                ->paginate(request()->get('take', 10));

            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                ItemPackagingSetItemResource::collection($data),
                null,
                $this->apiPaginator($data),
            );
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

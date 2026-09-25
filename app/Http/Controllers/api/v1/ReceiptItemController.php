<?php

namespace App\Http\Controllers\api\v1;

use App\ApiPaginatorTrait;
use App\Enums\ReceiptStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\ReceiptItemResource;
use App\Models\ReceiptItem;
use Illuminate\Http\Response;
use Throwable;

class ReceiptItemController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');

        try {
            $query = ReceiptItem::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            // Cast to string: receipt_status is varchar on Postgres.
            $data = $query->whereHas('receipt', function ($q) {
                $q->where('receipt_status', '!=', (string) ReceiptStatusEnum::Cancelled()->value);
            })->paginate($take);

            return $this->return_paginated_api(true, Response::HTTP_OK, null, ReceiptItemResource::collection($data), null, $this->apiPaginator($data));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $model = ReceiptItem::find($id);

            if (! $model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'ReceiptItem not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new ReceiptItemResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

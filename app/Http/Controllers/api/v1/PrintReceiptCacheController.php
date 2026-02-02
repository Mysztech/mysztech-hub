<?php

namespace App\Http\Controllers\api\v1;

use App\ApiPaginatorTrait;
use App\Enums\PrintReceiptCacheStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\PrintReceiptCacheResource;
use App\Models\PrintReceiptCache;
use Illuminate\Http\Response;
use Throwable;

class PrintReceiptCacheController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');

        try {
            // Build query for print cache
            $query = PrintReceiptCache::whereIn('status', [
                    PrintReceiptCacheStatusEnum::Pending()->value,
                    // PrintReceiptCacheStatusEnum::Failed()->value,
                ])
                ->whereNotNull('print_data');

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            $data = $query->paginate($take);

            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                PrintReceiptCacheResource::collection($data),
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
            $printReceiptCache = PrintReceiptCache::find($id);

            if (!$printReceiptCache) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Print receipt cache not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new PrintReceiptCacheResource($printReceiptCache), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

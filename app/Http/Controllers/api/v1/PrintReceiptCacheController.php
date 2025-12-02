<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use App\Models\PrintReceiptCache;
use App\Http\Resources\v1\PrintReceiptCacheResource;
use App\Models\Outlet;
use App\Models\PosDevice;
use App\Enums\PrintReceiptCacheStatusEnum;

class PrintReceiptCacheController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        // Headers
        $posDeviceId = request()->header('pos-device-id');
        $lastSyncAt  = request()->header('last-sync-at');

        // Validate POS Device ID
        if (!$posDeviceId) {
            return $this->return_api(
                false,
                Response::HTTP_UNPROCESSABLE_ENTITY,
                __('Invalid POS Device ID'),
                null,
                null
            );
        }

        $take = request()->get('take', 10);

        try {
            // get pos model from pos device id
            $posDevice = PosDevice::find($posDeviceId);
            if (!$posDevice || !$posDevice->isActive()) {
                throw new \Exception(__('POS Device not found'));
            }
            
            if (!$posDevice->outlet) {
                throw new \Exception(__('Outlet not found'));
            }
            
            $outlet = $posDevice->outlet;

            // Build query for print cache
            $query = PrintReceiptCache::where('outlet_id', $outlet->id)
                ->whereIn('status', [
                    PrintReceiptCacheStatusEnum::Pending()->value,
                    PrintReceiptCacheStatusEnum::Failed()->value
                ])
                ->orderByDesc('updated_at');

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            $paginatedResult = $query->paginate($take);
            $listPrintCaches = $paginatedResult->items();

            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                PrintReceiptCacheResource::collection($listPrintCaches),
                null,
                $this->apiPaginator($paginatedResult)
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

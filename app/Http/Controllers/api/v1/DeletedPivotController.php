<?php

namespace App\Http\Controllers\api\v1;

use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\DeletedPivotResource;
use App\Models\DeletedPivot;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Throwable;

class DeletedPivotController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');

        try {
            if ($lastSyncAt && Carbon::parse($lastSyncAt)->year <= 2001) {
                return $this->return_paginated_api(true, Response::HTTP_OK, null, [], null, $this->apiPaginator(new LengthAwarePaginator([], 0, (int) $take)));
            }

            $query = DeletedPivot::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            $data = $query->paginate($take);

            return $this->return_paginated_api(true, Response::HTTP_OK, null, DeletedPivotResource::collection($data), null, $this->apiPaginator($data));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $deletedPivot = DeletedPivot::find($id);

            if (! $deletedPivot) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Deleted pivot not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new DeletedPivotResource($deletedPivot), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

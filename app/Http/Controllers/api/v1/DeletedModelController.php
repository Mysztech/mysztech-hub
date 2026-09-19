<?php

namespace App\Http\Controllers\api\v1;

use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\DeletedModelResource;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\DeletedModels\Models\DeletedModel;
use Throwable;

class DeletedModelController extends Controller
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

            $query = DeletedModel::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            $data = $query->paginate($take);

            return $this->return_paginated_api(true, Response::HTTP_OK, null, DeletedModelResource::collection($data), null, $this->apiPaginator($data));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $deletedModel = DeletedModel::find($id);

            if (! $deletedModel) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Deleted model not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new DeletedModelResource($deletedModel), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

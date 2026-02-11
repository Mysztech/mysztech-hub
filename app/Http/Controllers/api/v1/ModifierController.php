<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\Modifier;
use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\ModifierResource;

class ModifierController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');
        // $outletId = request()->get('outlet', null);

        try {
            $query = Modifier::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            // if ($outletId) {
            //     $data = Modifier::whereHas('outlets', fn($q) => $q->where('outlets.id', $outletId))
            //         ->paginate($take);
            // } else {
            $data = $query->paginate($take);
            // }

            return $this->return_paginated_api(true, Response::HTTP_OK, null, ModifierResource::collection($data), null, $this->apiPaginator($data));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $model = Modifier::find($id);

            if (!$model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Modifier not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new ModifierResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

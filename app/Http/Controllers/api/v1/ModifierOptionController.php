<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\ModifierOption;
use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\ModifierOptionResource;

class ModifierOptionController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');

        try {
            $query = ModifierOption::whereHas('modifier');
            
            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }
            
            $data = $query->paginate($take);
            return $this->return_paginated_api(true, Response::HTTP_OK, null, ModifierOptionResource::collection($data), null, $this->apiPaginator($data));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $model = ModifierOption::find($id);

            if (!$model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'ModifierOption not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new ModifierOptionResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

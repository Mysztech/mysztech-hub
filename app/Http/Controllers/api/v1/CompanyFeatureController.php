<?php

namespace App\Http\Controllers\api\v1;

use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\CompanyFeatureResource;
use App\Models\CompanyFeature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Throwable;

class CompanyFeatureController extends Controller
{
    use ApiPaginatorTrait;

    /**
     * Get a list of feature company relationships
     *
     * @return JsonResponse
     */
    public function list()
    {
        $take = request()->get('take', 10);
        // $lastSyncAt = request()->header('last-sync-at');

        try {
            $query = CompanyFeature::query();

            // if ($lastSyncAt) {
            //     $query->where('updated_at', '>', $lastSyncAt);
            // }

            $data = $query->paginate($take);

            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                CompanyFeatureResource::collection($data),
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
            $model = CompanyFeature::find($id);

            if (! $model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'CompanyFeature not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new CompanyFeatureResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

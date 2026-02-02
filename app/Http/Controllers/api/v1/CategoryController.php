<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Http\Resources\v1\CategoryResource;
use App\Models\Shift;

class CategoryController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);  // Default limit to 1000 records
        $lastSyncAt = request()->header('last-sync-at');

        try {

            $categories = Category::query();
            
            if ($lastSyncAt) {
                $categories->where('updated_at', '>', $lastSyncAt);
            }

            $data = $categories->paginate($take);
            // Return paginated response using ApiPaginatorTrait and CategoryResource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                CategoryResource::collection($data),
                null,
                $this->apiPaginator($data)
            );
        } catch (Throwable $th) {
            // Error handling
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
            $category = Category::find($id);

            if (!$category) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Category not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new CategoryResource($category), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

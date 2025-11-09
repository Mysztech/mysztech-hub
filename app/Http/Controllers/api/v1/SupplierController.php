<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Requests\v1\SupplierListRequest;
use App\Http\Requests\v1\SupplierCreateRequest;
use App\Http\Requests\v1\SupplierUpdateRequest;
use App\Http\Resources\v1\SupplierResource;
use App\Models\Supplier;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SupplierController extends Controller
{
    use ApiPaginatorTrait;

    public function list(SupplierListRequest $request)
    {
        $take = $request->get('take', 10);

        try {
            $data = Supplier::paginate($take);

            return $this->return_paginated_api(true, Response::HTTP_OK, null, SupplierResource::collection($data), null, $this->apiPaginator($data));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function store(SupplierCreateRequest $request)
    {
        try {
            $supplier = Supplier::create($request->validated());

            return $this->return_api(true, Response::HTTP_CREATED, null, new SupplierResource($supplier), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $supplier = Supplier::find($id);

            if (!$supplier) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Supplier not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new SupplierResource($supplier), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function update(SupplierUpdateRequest $request, $id)
    {
        try {
            $supplier = Supplier::find($id);

            if (!$supplier) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Supplier not found', null, null);
            }

            $supplier->update($request->validated());

            return $this->return_api(true, Response::HTTP_OK, null, new SupplierResource($supplier), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function destroy($id)
    {
        try {
            $supplier = Supplier::find($id);

            if (!$supplier) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Supplier not found', null, null);
            }

            $supplier->delete();

            return $this->return_api(true, Response::HTTP_NO_CONTENT, null, null, null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}
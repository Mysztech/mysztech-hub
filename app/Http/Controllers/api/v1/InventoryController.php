<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Requests\v1\InventoryListRequest;
use App\Http\Requests\v1\InventoryCreateRequest;
use App\Http\Requests\v1\InventoryUpdateRequest;
use App\Http\Resources\v1\InventoryResource;
use App\Models\Inventory;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InventoryController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');

        try {
            $query = Inventory::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            $data = $query->paginate($take);

            return $this->return_paginated_api(true, Response::HTTP_OK, null, InventoryResource::collection($data), null, $this->apiPaginator($data));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function store(InventoryCreateRequest $request)
    {
        try {
            $inventory = Inventory::create($request->validated());

            return $this->return_api(true, Response::HTTP_CREATED, null, new InventoryResource($inventory), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $inventory = Inventory::find($id);

            if (!$inventory) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Inventory not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new InventoryResource($inventory), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function update(InventoryUpdateRequest $request, $id)
    {
        try {
            $inventory = Inventory::find($id);

            if (!$inventory) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Inventory not found', null, null);
            }

            $inventory->update($request->validated());

            return $this->return_api(true, Response::HTTP_OK, null, new InventoryResource($inventory), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function destroy($id)
    {
        try {
            $inventory = Inventory::find($id);

            if (!$inventory) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Inventory not found', null, null);
            }

            $inventory->delete();

            return $this->return_api(true, Response::HTTP_NO_CONTENT, null, null, null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

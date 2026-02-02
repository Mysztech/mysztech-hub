<?php

namespace App\Http\Controllers\api\v1;


use Throwable;
use App\ApiPaginatorTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\DepartmentPrinter;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\DepartmentPrinterResource;
use Illuminate\Support\Facades\Auth;


class DepartmentPrinterController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');

        try {
            $staff = Auth::user()->staff()->withoutGlobalScopes()->first();
            $query = DepartmentPrinter::query()->where('company_id', $staff?->company_id);

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            $data = $query->paginate($take);

            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                DepartmentPrinterResource::collection($data),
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
            $model = DepartmentPrinter::find($id);

            if (!$model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'DepartmentPrinter not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new DepartmentPrinterResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

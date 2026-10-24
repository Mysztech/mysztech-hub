<?php

namespace App\Http\Controllers\api\v1;

use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\ItemOutletPriceResource;
use App\Models\ItemOutletPrice;
use App\Models\Staff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

class ItemOutletPriceController extends Controller
{
    use ApiPaginatorTrait;

    public function list(Request $request)
    {
        $companyId = $this->companyId($request);

        if ($companyId === null) {
            return $this->return_api(false, Response::HTTP_FORBIDDEN, 'Your account is not linked to a company.', null, null);
        }

        $take = $request->get('take', 10);
        $lastSyncAt = $request->header('last-sync-at');

        try {
            $query = $this->queryForCompany($companyId);

            if ($lastSyncAt) {
                $query->withTrashed()->where('updated_at', '>', $lastSyncAt);
            }

            $data = $query->paginate($take);

            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                ItemOutletPriceResource::collection($data),
                null,
                $this->apiPaginator($data)
            );
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show(Request $request, string $id)
    {
        $companyId = $this->companyId($request);

        if ($companyId === null) {
            return $this->return_api(false, Response::HTTP_FORBIDDEN, 'Your account is not linked to a company.', null, null);
        }

        try {
            $model = $this->queryForCompany($companyId)->find($id);

            if (! $model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Item outlet price not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new ItemOutletPriceResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    private function companyId(Request $request): ?string
    {
        $staff = $request->user()?->staff()->withoutGlobalScopes()->first();

        return $staff instanceof Staff && filled($staff->company_id)
            ? (string) $staff->company_id
            : null;
    }

    private function queryForCompany(string $companyId): Builder
    {
        return ItemOutletPrice::query()
            ->whereHas('outlet', fn (Builder $query): Builder => $query->where('company_id', $companyId));
    }
}

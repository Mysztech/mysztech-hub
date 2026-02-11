<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\WorldDivisionResource;
use Khsing\World\Models\Country;
use Khsing\World\Models\Division;
use Illuminate\Http\Response;

class WorldDivisionController extends Controller
{
    use ApiPaginatorTrait;

    /**
     * Get list of divisions (for Malaysia, Indonesia, Singapore only)
     */
    public function list()
    {
        $take = request()->query('take', 50);

        try {

            // Get country IDs for MY, ID, SG
            $countryIds = Country::whereIn('code', ['MY'])
                ->pluck('id');

            $divisions = Division::query();

            $divisions =  $divisions->whereIn('country_id', $countryIds)
                ->paginate($take);

            return $this->return_paginated_api(true, Response::HTTP_OK, null, WorldDivisionResource::collection($divisions), null, $this->apiPaginator($divisions));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $division = Division::find($id);

            if (!$division) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Division not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new WorldDivisionResource($division), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\WorldCityResource;
use Khsing\World\Models\Country;
use Khsing\World\Models\City;
use Illuminate\Http\Response;

class WorldCityController extends Controller
{
    use ApiPaginatorTrait;

    /**
     * Get list of cities (for Malaysia, Indonesia, Singapore only)
     */
    public function list()
    {
        $take = request()->query('take', 50);

        try {

            // Get country IDs for MY, ID, SG
            $countryIds = Country::whereIn('code', ['MY'])
                ->pluck('id');

            $cities = City::query();

            $cities =  $cities->whereIn('country_id', $countryIds)
                ->paginate($take);

            return $this->return_paginated_api(true, Response::HTTP_OK, null, WorldCityResource::collection($cities), null, $this->apiPaginator($cities));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $city = City::find($id);

            if (!$city) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'City not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new WorldCityResource($city), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

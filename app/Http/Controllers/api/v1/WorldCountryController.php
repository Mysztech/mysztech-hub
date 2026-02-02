<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\WorldCountryResource;
use Khsing\World\Models\Country;
use Illuminate\Http\Response;

class WorldCountryController extends Controller
{
    use ApiPaginatorTrait;

    /**
     * Get list of countries (Malaysia, Indonesia, Singapore only)
     */
    public function list()
    {
        try {
            $take = request()->query('take', 50);
            $take = is_numeric($take) ? (int) $take : 50;

            // Get countries for MY, ID, SG
            $countries = Country::whereIn('code', ['MY'])
                ->paginate($take);

            return $this->return_paginated_api(true, Response::HTTP_OK, null, WorldCountryResource::collection($countries), null, $this->apiPaginator($countries));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $country = Country::find($id);

            if (!$country) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Country not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new WorldCountryResource($country), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}
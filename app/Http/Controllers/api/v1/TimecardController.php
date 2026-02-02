<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\ApiPaginatorTrait;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\TimecardResource;
use App\Models\Timecard;
use Illuminate\Http\Response;

class TimecardController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10);
        $lastSyncAt = request()->header('last-sync-at');

        try {
            $query = Timecard::query();

            if ($lastSyncAt) {
                $query->where('updated_at', '>', $lastSyncAt);
            }

            $data = $query->paginate($take);


            return $this->return_paginated_api(true, Response::HTTP_OK, null, TimecardResource::collection($data), null, $this->apiPaginator($data));
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }

    public function show($id)
    {
        try {
            $timecard = Timecard::find($id);

            if (!$timecard) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Timecard not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new TimecardResource($timecard), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

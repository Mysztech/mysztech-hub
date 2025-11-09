<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use App\ApiPaginatorTrait;
use App\Models\User;

class PrintingLogController extends Controller
{
    // public function insert()
    // {

    //     try {
    //         $data = User::whereHas('staff')->paginate($take);
    //         return $this->return_api(true, Response::HTTP_OK, "Ok", null, null);
    //     } catch (Throwable $th) {
    //         return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
    //     }
    // }
}

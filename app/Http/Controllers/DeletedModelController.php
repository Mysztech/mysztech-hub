<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Spatie\DeletedModels\Models\DeletedModel;

class DeletedModelController extends Controller
{
    public function index()
    {
        $items = DeletedModel::latest()->get();

        return response()->json([
            'data' => $items
        ]);
    }
}

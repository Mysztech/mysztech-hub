<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PermissionResource;
use Illuminate\Http\Response;
use Spatie\Permission\Models\Permission;
use Throwable;

class PermissionController extends Controller
{
    public function list()
    {

        try {

            // Get POS permission names using the accessor
            $permissionNames = auth()->user()->pos_permissions;

            // Get full permission objects
            $perms = Permission::whereIn('name', $permissionNames)->get();

            return $this->return_api(
                true,
                Response::HTTP_OK,
                null,
                PermissionResource::collection($perms),
                null
            );
        } catch (Throwable $th) {
            // Error handling
            return $this->return_api(
                false,
                Response::HTTP_INTERNAL_SERVER_ERROR,
                $th->getMessage(),
                null,
                null
            );
        }
    }

    public function all()
    {
        try {
            // Get all permissions
            $perms = Permission::where('name', 'like', 'pos::%')->get();

            return $this->return_api(
                true,
                Response::HTTP_OK,
                null,
                PermissionResource::collection($perms),
                null
            );
        } catch (Throwable $th) {
            // Error handling
            return $this->return_api(
                false,
                Response::HTTP_INTERNAL_SERVER_ERROR,
                $th->getMessage(),
                null,
                null
            );
        }
    }
}

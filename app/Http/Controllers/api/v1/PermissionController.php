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

            // Get all permissions
            $perms = auth()->user()->getPermissionNames()->toArray();
            $perms = array_filter($perms, function ($perm) {
                return str_starts_with($perm, 'pos::');
            });
            // fix array keys
            $perms = array_values($perms);

            return $this->return_api(
                true,
                Response::HTTP_OK,
                null,
                [
                    'permissions' => $perms,
                    'user_id' => auth()->id(),
                ],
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
            $perms = Permission::pluck('name')->toArray();
            $perms = array_filter($perms, function ($perm) {
                return str_starts_with($perm, 'pos::');
            });
            // fix array keys
            $perms = array_values($perms);

            return $this->return_api(
                true,
                Response::HTTP_OK,
                null,
                $perms,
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

    public function list2()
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

    public function all2()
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

    public function show($id)
    {
        try {
            $model = Permission::find($id);

            if (!$model) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Permission not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new PermissionResource($model), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}

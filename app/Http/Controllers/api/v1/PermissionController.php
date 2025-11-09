<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Spatie\Permission\Models\Permission;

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
            //fix array keys
            $perms = array_values($perms);

            return $this->return_api(
                true,
                Response::HTTP_OK,
                null,
                [
                    'permissions' => $perms,
                    'user_id' => auth()->id()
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
            //fix array keys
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
}

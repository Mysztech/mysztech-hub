<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id" => $this->id,
            "name" => $this->name,
            "email" => $this->email,
            "phone_no" => $this->phone_no,
            'pos_permissions' => $this->pos_permissions != null ? json_encode($this->pos_permissions) : null,
            "created_at" => $this->created_at,
            "updated_at" => $this->updated_at,
            "access_token" => $this->when($this->access_token != null, function () {
                return $this->access_token;
            }),
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            "id" => $this->id,
            "name" => $this->name,
            "email" => $this->email,
            "phone_no" => $this->phone_no,
            "ic_no" => $this->ic_no,
            //'is_admin' => $this->when(Auth::user()->hasRole('super-admin'), true),
            "profile_photo" => $this->getPhotoUrl(),
            "thumbnail" => $this->getThumbnailUrl(),
            "access_token" => $this->when($this->id == auth()->id(), function () {
                return $this->accessToken;
            }),
        ];
    }

    public function getPhotoUrl()
    {
        if ($this->profile_photo_path != null) {
            return asset('storage/user_profile/profile-photos') . '/' . $this->id . '/' . $this->profile_photo_path;
        }
        return $this->profile_photo_url;
    }

    public function getThumbnailUrl()
    {
        if ($this->profile_photo_path != null) {
            return asset('storage/user_profile/thumbnail') . '/' . $this->id . '/' . $this->profile_photo_path;
        }
        return $this->profile_photo_url;
    }
}

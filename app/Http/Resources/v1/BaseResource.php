<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Resources\Json\JsonResource;

class BaseResource extends JsonResource
{
    protected function formatTimestamp($timestamp)
    {
        return $timestamp?->setTimezone(config('app.timezone'));
    }
}

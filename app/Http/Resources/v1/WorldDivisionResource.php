<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorldDivisionResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id ?? null,
            'country_id' => $this->country_id ?? null,
            'name' => $this->name ?? null,
            'full_name' => $this->full_name ?? null,
            'code' => $this->code ?? null,
            'has_city' => (bool) ($this->has_city ?? false),
        ];
    }
}
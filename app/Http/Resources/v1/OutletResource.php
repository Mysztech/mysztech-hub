<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OutletResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'postcode' => $this->postcode,
            'phone_no' => $this->phone_no,
            'description' => $this->description,
            'company_id' => $this->company_id,
            'is_enabled_open_order' => $this->is_enabled_open_order,
            'next_order_number' => $this->next_order_number,
            'world_country_id' => $this->world_country_id,
            'world_division_id' => $this->world_division_id,
            'world_city_id' => $this->world_city_id,
            'full_address' => $this->full_address,
            'created_at' => $this->formatTimestamp($this->created_at),
            'updated_at' => $this->formatTimestamp($this->updated_at),
        ];
    }
}

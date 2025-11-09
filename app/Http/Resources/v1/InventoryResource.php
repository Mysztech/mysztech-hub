<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'name' => $this->name,
            'id' => $this->id,
            'company_id' => $this->company_id,
            'current_quantity' => $this->current_quantity,
            'average_cost' => $this->average_cost,
            'selling_price' => $this->selling_price,
            'last_cost' => $this->last_cost,
            'created_by_id' => $this->created_by_id,
            'updated_by_id' => $this->updated_by_id,
            'created_at' => $this->formatTimestamp($this->created_at),
            'updated_at' => $this->formatTimestamp($this->updated_at),
            'category_id' => $this->category_id,
            'is_enabled' => $this->is_enabled,
        ];
    }
}

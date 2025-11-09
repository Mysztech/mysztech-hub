<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryOutletResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'outlet_id' => $this->outlet_id,
            'inventory_id' => $this->inventory_id,
            'current_quantity' => $this->current_quantity,
            'low_stock_threshold' => $this->low_stock_threshold,
            'low_stock_notified_at' => $this->low_stock_notified_at,
            'created_at' => $this->formatTimestamp($this->created_at),
            'updated_at' => $this->formatTimestamp($this->updated_at),
            'is_enabled' => $this->is_enabled,
        ];
    }
}

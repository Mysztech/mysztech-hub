<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TableResource extends BaseResource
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
            'table_section_id' => $this->table_section_id,
            'left' => $this->left,
            'top' => $this->top,
            'name' => $this->name,
            'type' => $this->type,
            'status' => $this->status,
            'staff_id' => $this->staff_id,
            'customer_id' => $this->customer_id,
            'sale_id' => $this->sale_id,
            'predefined_order_id' => $this->predefined_order_id,
            'seats' => $this->seats,
            'outlet_id' => $this->outlet_id,
            'created_at' => $this->formatTimestamp($this->created_at),
            'updated_at' => $this->formatTimestamp($this->updated_at),
        ];
    }
}

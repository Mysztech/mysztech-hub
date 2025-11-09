<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\v1\PredefinedOrderResource;
use App\Http\Resources\v1\OrderOptionResource;
use App\Http\Resources\v1\OutletResource;

class SaleResource extends BaseResource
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
            'staff_id' => $this->staff_id,
            'table_id' => $this->table_id,
            'table_name' => $this->table_name,
            'running_number' => $this->running_number,
            'predefined_order_id' => $this->predefined_order_id,
            'order_option_id' => $this->order_option_id,
            'outlet_id' => $this->outlet_id,
            'name' => $this->name,
            'remarks' => $this->remarks,
            'total_price' => $this->total_price,
            'sale_item_count' => $this->sale_item_count,
            'charged_at' => $this->charged_at,
            'created_at' => $this->formatTimestamp($this->created_at),
            'updated_at' => $this->formatTimestamp($this->updated_at),
        ];
    }
}

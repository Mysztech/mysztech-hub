<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryTransactionResource extends BaseResource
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
            'inventory_id' => $this->inventory_id,
            'company_id' => $this->company_id,
            'outlet_id' => $this->outlet_id,
            'type' => $this->type,
            'reason' => $this->reason,
            'quantity' => $this->quantity, //prev quantity before adjustment
            'counted_quantity' => $this->counted_quantity,
            'difference_quantity' => $this->difference_quantity,
            'unit_cost' => $this->unit_cost,
            'total_cost' => $this->total_cost,
            'supplier_id' => $this->outlet_id,
            'performed_by_id' => $this->performed_by_id,
            'performed_at' => $this->performed_at,
            'notes' => $this->notes,
            'created_at' =>  $this->created_at,
            'updated_at' => $this->formatTimestamp($this->updated_at),
            'stock_after' => $this->stock_after,
            'name' => $this->name
        ];
    }
}

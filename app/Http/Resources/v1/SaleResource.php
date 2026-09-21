<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;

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
            'customer_id' => $this->customer_id,
            'table_id' => $this->table_id,
            'table_name' => $this->table_name,
            'running_number' => $this->running_number,
            'predefined_order_id' => $this->predefined_order_id,
            'order_option_id' => $this->order_option_id,
            'outlet_id' => $this->outlet_id,
            'sale_item_ids_to_print' => $this->sale_item_ids_to_print != null ? json_encode($this->sale_item_ids_to_print) : null,
            'sale_item_ids_to_print_void' => $this->sale_item_ids_to_print_void != null ? json_encode($this->sale_item_ids_to_print_void) : null,
            'name' => $this->name,
            'remarks' => $this->remarks,
            'total_price' => $this->total_price,
            'charged_at' => $this->charged_at,
            'sale_items' => $this->sale_items != null ? json_encode($this->sale_items) : null,
            'sale_modifiers' => $this->sale_modifiers != null ? json_encode($this->sale_modifiers) : null,
            'sale_modifier_options' => $this->sale_modifier_options != null ? json_encode($this->sale_modifier_options) : null,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

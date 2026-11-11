<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleItemResource extends BaseResource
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
            'item_id' => $this->item_id,
            'category_id' => $this->category_id,
            'sale_id' => $this->sale_id,
            'variant_option_id' => $this->variant_option_id,
            'inventory_id' => $this->inventory_id,
            'price' => $this->price,
            'base_price' => $this->base_price,
            'quantity' => $this->quantity,
            'quantity_printed' => $this->quantity_printed,
            'cost' => $this->cost,
            'sold_by' => $this->sold_by,
            'is_voided' => $this->is_voided,
            'is_printed_voided' => $this->is_printed_voided,
            'is_printed_kitchen' => $this->is_printed_kitchen,
            'discount_total' => $this->discount_total,
            'tax_after_discount' => $this->tax_after_discount,
            'total_after_disc_and_tax' => $this->total_after_disc_and_tax,
            'tax_included_after_discount' => $this->tax_included_after_discount,
            'comments' => $this->comments,
            'sale_modifier_count' => $this->sale_modifier_count,
            'modifier_json' => $this->modifier_json != null ? json_encode($this->modifier_json) : null,
            'variant_option_json' => $this->variant_option_json != null ? json_encode($this->variant_option_json) : null,
            'packaging_selection_json' => $this->packaging_selection_json != null ? json_encode($this->packaging_selection_json) : null,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

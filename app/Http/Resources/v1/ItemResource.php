<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemResource extends BaseResource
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
            'name' => $this->name,
            'category_id' => $this->category_id,
            'variants_enabled' => $this->variants_enabled ?? false,
            'tracking_enabled' => $this->tracking_enabled ?? false,
            'outlet_pricing_enabled' => $this->outlet_pricing_enabled ?? false,
            'variant_option_json' => ($this->variants_enabled && $this->variant_option_json != null)
                ? json_encode($this->variant_option_json)
                : json_encode([]),
            'barcode' => $this->barcode,
            'description' => $this->description,
            'sold_by' => $this->sold_by,
            'unit' => $this->unit,
            'sku' => $this->sku,
            'price' => $this->price,
            'cost' => $this->cost,
            'item_representation_id' => $this->item_representation_id,
            'inventory_id' => ($this->tracking_enabled && !$this->variants_enabled)
                ? $this->inventory_id
                : null,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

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
        $outletPricingEnabled = (bool) ($this->outlet_pricing_enabled ?? false);
        $variants = $this->variant_option_json ?? [];

        // The POS currently deserializes these values as non-null numbers before
        // applying the outlet-specific price it syncs separately. Do not persist
        // a fake base price: expose zero only in the transport payload while
        // outlet pricing is active and an item/variant has no global price.
        if ($outletPricingEnabled && $this->variants_enabled) {
            $variants = collect($variants)
                ->map(function (array $variant): array {
                    if (($variant['price'] ?? null) === null) {
                        $variant['price'] = 0;
                    }

                    return $variant;
                })
                ->all();
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'category_id' => $this->category_id,
            'variants_enabled' => $this->variants_enabled ?? false,
            'tracking_enabled' => $this->tracking_enabled ?? false,
            'outlet_pricing_enabled' => $outletPricingEnabled,
            'packaging_enabled' => $this->packaging_enabled ?? false,
            'variant_option_json' => ($this->variants_enabled && $variants !== [])
                ? json_encode($variants)
                : json_encode([]),
            'barcode' => $this->barcode,
            'description' => $this->description,
            'sold_by' => $this->sold_by,
            'unit' => $this->unit,
            'sku' => $this->sku,
            'price' => $outletPricingEnabled && $this->price === null ? 0 : $this->price,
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

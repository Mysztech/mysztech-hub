<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;

class ItemOutletPriceResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_id' => $this->item_id,
            'outlet_id' => $this->outlet_id,
            'variant_key' => $this->variant_key,
            'selling_price' => $this->selling_price,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
        ];
    }
}

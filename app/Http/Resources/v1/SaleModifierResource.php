<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleModifierResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Ijat nak id, sebab dia dah guna dekat save order. so even pivot kena ada
            'id' => $this->id,
            'sale_item_id' => $this->sale_item_id,
            'modifier_id' => $this->modifier_id,
            'sale_modifier_option_count' => $this->sale_modifier_option_count,
            'created_at' =>$this->created_at,
            'updated_at' =>$this->updated_at,
        ];
    }
}

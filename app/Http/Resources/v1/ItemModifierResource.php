<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemModifierResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'item_id' => $this->item_id,
            'modifier_id' => $this->modifier_id,
            'required_num' => $this->required_num,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

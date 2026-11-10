<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;

class ItemPackagingSetItemResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_packaging_set_id' => $this->item_packaging_set_id,
            'unit_item_id' => $this->unit_item_id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

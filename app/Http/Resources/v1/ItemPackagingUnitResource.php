<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;

class ItemPackagingUnitResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'item_id' => $this->item_id,
            'unit_item_id' => $this->unit_item_id,
            'quantity' => $this->quantity,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;

class ItemPackagingSetResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_id' => $this->item_id,
            'name' => $this->name,
            'selection_count' => $this->selection_count,
            'order_column' => $this->order_column,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TableSectionResource extends BaseResource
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
            'name' => $this->name,
            'bg_color' => $this->bg_color,
            'bg_texture_type' => $this->bg_texture_type,
            'outlet_id' => $this->outlet_id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            // 'tables' => TableResource::collection($this->whenLoaded('tables')),
        ];
    }
}

<?php

namespace App\Http\Resources\v1;

class DeletedPivotResource extends BaseResource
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
            'pivot_table' => $this->pivot_table,
            'parent_model' => class_basename($this->parent_model),
            'parent_key' => $this->parent_key,
            'related_model' => class_basename($this->related_model),
            'related_key' => $this->related_key,
            'pivot_values' => $this->pivot_values,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

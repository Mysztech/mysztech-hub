<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShiftResource extends BaseResource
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
            'outlet_id' => $this->outlet_id,
            'opened_by' => $this->opened_by,
            'closed_by' => $this->closed_by,
            'pos_device_id' => $this->pos_device_id,
            'pos_device_name' => $this->pos_device_name,
            'starting_cash' => $this->starting_cash,
            'expected_cash' => $this->expected_cash,
            'actual_cash' => $this->actual_cash,
            'short_cash' => $this->short_cash,
            'cash_refunds' => $this->cash_refunds,
            'cash_payments' => $this->cash_payments,
            'sales_summary_json' => $this->sales_summary_json != null ? json_encode($this->sales_summary_json) : null,
            'is_print' => $this->is_print,
            'closed_at' => $this->closed_at,
            'created_at' => $this->formatTimestamp($this->created_at),
            'updated_at' => $this->formatTimestamp($this->updated_at),
        ];
    }
}

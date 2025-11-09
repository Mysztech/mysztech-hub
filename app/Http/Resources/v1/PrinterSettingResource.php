<?php

namespace App\Http\Resources\v1;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrinterSettingResource extends BaseResource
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
            'model' => $this->model,
            'interface' => (string)$this->interface,
            'identifier_address' => $this->identifier_address,
            'paper_width' => $this->paper_width,
            'print_receipt_bills' => $this->print_receipt_bills,
            'print_orders' => $this->print_orders,
            'automatically_print_receipt' => $this->automatically_print_receipt,
            'categories' => $this->categories != null ? json_encode($this->categories) : null,
            'department_printer_json' => $this->department_printer_json != null ? json_encode($this->department_printer_json) : null,
            'outlet_id' => $this->outlet_id,
            'custom_cd_command' => $this->custom_cd_command,
            'pos_device_id' => $this->pos_device_id,
            'created_at' => $this->formatTimestamp($this->created_at),
            'updated_at' => $this->formatTimestamp($this->updated_at),
        ];
    }
}

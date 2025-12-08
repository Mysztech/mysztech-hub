<?php

namespace App\Http\Resources\v1;

class PrintReceiptCacheResource extends BaseResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'sale_id' => $this->sale_id,
            'outlet_id' => $this->outlet_id,
            'shift_id' => $this->shift_id,
            'print_type' => $this->print_type,
            'order_number' => $this->order_number,
            'table_number' => $this->table_number,
            'paper_width' => $this->paper_width,
            'print_data' => $this->print_data != null ? json_encode($this->print_data) : null,
            'department_printer_id' => $this->department_printer_id,
            'printer_setting_id' => $this->printer_setting_id,
            'status' => $this->status,
            'printed_attempts' => $this->printed_attempts,
            'last_error' => $this->last_error,
            'created_at' => $this->created_at,
            'printed_at' => $this->printed_at,
            'updated_at' => $this->updated_at,
            'pos_device_id' => $this->pos_device_id,
        ];
    }
}

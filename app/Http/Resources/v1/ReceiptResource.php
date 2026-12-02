<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;

class ReceiptResource extends BaseResource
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
            'show_uuid' => $this->show_uuid,
            'outlet_id' => $this->outlet_id,
            'shift_id' => $this->shift_id,
            'staff_id' => $this->staff_id,
            'staff_name' => $this->staff_name,
            'ordered_by_staff_id' => $this->ordered_by_staff_id,
            'ordered_by_staff_name' => $this->ordered_by_staff_name,
            'customer_name' => $this->customer_name,
            'cash' => $this->cash,
            'refunded_receipt_id' => $this->refunded_receipt_id,
            'payment_type' => $this->payment_type,
            'order_option' => $this->order_option,
            'order_option_id' => $this->order_option_id,
            'receipt_status' => $this->receipt_status,
            'total_discount' => $this->total_discount,
            'tax_percentage' => $this->tax_percentage,
            'payable_amount' => $this->payable_amount,
            'cost' => $this->cost,
            'gross_sale' => $this->gross_sale,
            'net_sale' => $this->net_sale,
            'total_collected' => $this->total_collected,
            'gross_profit' => $this->gross_profit,
            'pos_device_name' => $this->pos_device_name,
            'pos_device_id' => $this->pos_device_id,
            'open_order_name' => $this->open_order_name,
            'adjusted_price' => $this->adjusted_price,
            'total_taxes' => $this->total_taxes,
            'total_included_taxes' => $this->total_included_taxes,
            'total_cash_rounding' => $this->total_cash_rounding,
            'remarks' => $this->remarks,
            'receipt_note' => $this->receipt_note,
            'running_number' => (string) $this->running_number,
            'is_change_payment_type' => $this->is_change_payment_type,
            'table_name' => $this->table_name,
            'order_start_time' => $this->order_start_time,
            'order_end_time' => $this->order_end_time,
            'duration' => $this->duration,
            // Encode this URL in the POS payment-success QR code.
            'digital_receipt_url' => $this->resource->digitalReceiptUrl(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'split_amount' => $this->split_amount != null ? json_encode($this->split_amount) : null,
        ];
    }
}

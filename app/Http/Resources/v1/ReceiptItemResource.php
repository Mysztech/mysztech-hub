<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReceiptItemResource extends BaseResource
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
            'receipt_id' => $this->receipt_id,
            'item_id' => $this->item_id,
            'sku' => $this->sku,
            'barcode' => (string) $this->barcode,
            'name' => $this->name,
            'price' => $this->price,
            'cost' => $this->cost,
            'quantity' => $this->quantity,
            'total_discount' => $this->total_discount,
            'total_tax' => $this->total_tax,
            'net_sale' => $this->net_sale,
            'category' => $this->category,
            'total_refunded' => $this->total_refunded,
            'is_refunded' => $this->is_refunded,
            'comment' => $this->comment,
            'sold_by' => $this->sold_by,
            'modifiers' => $this->modifiers != null ?  json_encode($this->modifiers) : null,
            'variants' => $this->variants != null ? json_encode($this->variants) : null,
            'discounts' =>  $this->discounts != null ? json_encode($this->discounts) : null,
            'taxes' =>  $this->taxes != null ? json_encode($this->taxes) : null,
            'tax_included_after_discount' => $this->tax_included_after_discount,
            'category_id' => $this->category_id,
            'gross_amount' => $this->gross_amount,
            'created_at' => $this->formatTimestamp($this->created_at),
            'updated_at' => $this->formatTimestamp($this->updated_at),
        ];
    }
}

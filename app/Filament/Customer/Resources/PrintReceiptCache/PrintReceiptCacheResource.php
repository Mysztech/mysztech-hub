<?php

namespace App\Filament\Customer\Resources\v1\PrintReceiptCache;

use App\Models\PosDevice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrintReceiptCacheResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'sale_id' => $this->sale_id,
            'outlet_id' => $this->outlet_id,
            'shift_id' => $this->shift_id,
            'print_type' => $this->print_type,
            'status' => $this->status,
            'order_number' => $this->order_number,
            'updated_at' => $this->updated_at,
        ];
    }
    
}

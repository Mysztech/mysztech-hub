<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ReceiptSettingResource extends BaseResource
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
            'emailed_logo' => $this->emailed_logo,
            'emailed_logo_name' => $this->emailed_logo_name,
            'printed_logo' => $this->printed_logo,
            'printed_logo_name' => $this->printed_logo_name,
            'header' => $this->header,
            'footer' => $this->footer,
            'email_logo_url' => $this->emailed_logo ? Storage::disk('receipt')->url($this->emailed_logo) : null,
            'print_logo_url' => $this->printed_logo ? Storage::disk('receipt')->url($this->printed_logo) : null,
            'company_name' => $this->outlet->company->name,
            'outlet_name' => $this->outlet->name,
            'created_at' => $this->formatTimestamp($this->created_at),
            'updated_at' => $this->formatTimestamp($this->updated_at),
        ];
    }
}

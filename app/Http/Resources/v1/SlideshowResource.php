<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Storage;

class SlideshowResource extends BaseResource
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
            'title' => $this->title,
            'description' => $this->description,
            'greetings' => $this->greetings,
            'feedback_description' => $this->feedback_description,
            'promotion_link' => $this->promotion_link,
            'qr_payment_path' => $this->qr_payment_path,
            'qr_payment_url' => $this->qr_payment_url,
            'images' => $this->images,
            'image_names' => $this->image_names,
            'download_urls' => $this->download_urls,
            'created_at' => $this->formatTimestamp($this->created_at),
            'updated_at' => $this->formatTimestamp($this->updated_at),
        ];
    }
}

<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorldCountryResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id ?? null,
            'name' => $this->name ?? null,
            'full_name' => $this->full_name ?? null,
            'code' => $this->code ?? null,
            'code_alpha3' => $this->code_alpha3 ?? null,
            'capital' => $this->capital ?? null,
            'currency_name' => $this->currency_name ?? null,
            'currency_code' => $this->currency_code ?? null,
            'callingcode' => $this->callingcode ?? null,
            'emoji' => $this->emoji ?? null,
            'tld' => $this->tld ?? null,
            'continent_id' => $this->continent_id ?? null,
            'has_division' => (bool) ($this->has_division ?? false),
        ];
    }
}
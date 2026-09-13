<?php

namespace App\Http\Requests\OnlineOrdering;

use Illuminate\Foundation\Http\FormRequest;

class QuoteOnlineOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fulfillment_type' => ['required', 'in:pickup,delivery'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.item_id' => ['required', 'string', 'max:26'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'items.*.variant_id' => ['nullable', 'string', 'max:100'],
            'items.*.modifier_option_ids' => ['nullable', 'array', 'max:50'],
            'items.*.modifier_option_ids.*' => ['string', 'max:26'],
            'items.*.remarks' => ['nullable', 'string', 'max:500'],
        ];
    }
}

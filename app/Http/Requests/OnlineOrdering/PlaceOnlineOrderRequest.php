<?php

namespace App\Http\Requests\OnlineOrdering;

class PlaceOnlineOrderRequest extends QuoteOnlineOrderRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'customer' => ['required', 'array'],
            'customer.name' => ['required', 'string', 'max:120'],
            'customer.phone' => ['required', 'string', 'max:40'],
            'customer.email' => ['nullable', 'email:rfc,dns', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'scheduled_for' => ['nullable', 'date', 'after:now'],
            'idempotency_key' => ['nullable', 'string', 'min:16', 'max:128'],
        ]);
    }
}

<?php

namespace App\Http\Requests\v1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class InventoryUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_quantity' => 'nullable|numeric|decimal:0,3',
            'committed_quantity' => 'nullable|numeric|decimal:0,3',
            'incoming_quantity' => 'nullable|numeric|decimal:0,3',
            'available_quantity' => 'nullable|numeric|decimal:0,3',
            'average_cost' => 'nullable|numeric|decimal:0,4',
            'last_cost' => 'nullable|numeric|decimal:0,4',
            'low_stock_threshold' => 'nullable|numeric|decimal:0,3',
            'low_stock_notified_at' => 'nullable|date_format:Y-m-d H:i:s',
            'label_tracking_enabled' => 'nullable|boolean',
            'default_supplier_id' => 'nullable|string|ulid|exists:suppliers,id',
        ];
    }
}
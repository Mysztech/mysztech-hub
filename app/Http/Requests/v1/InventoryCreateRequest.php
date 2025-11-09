<?php

namespace App\Http\Requests\v1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class InventoryCreateRequest extends FormRequest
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
            'company_id' => 'required|string|ulid|exists:companies,id',
            'outlet_id' => 'required|string|ulid|exists:outlets,id',
            'item_id' => 'required|string|ulid|exists:items,id',
            'variant_id' => 'nullable|string|ulid|exists:variant_options,id',
            'current_quantity' => 'required|numeric|decimal:0,3',
            'committed_quantity' => 'nullable|numeric|decimal:0,3',
            'incoming_quantity' => 'nullable|numeric|decimal:0,3',
            'available_quantity' => 'nullable|numeric|decimal:0,3',
            'average_cost' => 'nullable|numeric|decimal:0,4',
            'last_cost' => 'nullable|numeric|decimal:0,4',
            'low_stock_threshold' => 'nullable|numeric|decimal:0,3',
            'label_tracking_enabled' => 'nullable|boolean',
            'default_supplier_id' => 'nullable|string|ulid|exists:suppliers,id',
        ];
    }
}
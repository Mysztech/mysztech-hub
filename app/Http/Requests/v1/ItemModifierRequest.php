<?php

namespace App\Http\Requests\v1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ItemModifierRequest extends FormRequest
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
            'item_modifier' => "nullable|array|max:100",
            'item_modifier.*.item_id' => "required|string",
            'item_modifier.*.modifier_id' => "required|string",
            'item_modifier.*.required_num' => "nullable|integer|min:1",
        ];
    }
}

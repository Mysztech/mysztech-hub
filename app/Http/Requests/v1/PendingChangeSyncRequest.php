<?php

namespace App\Http\Requests\v1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PendingChangeSyncRequest extends FormRequest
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
            'changes' => 'required|array',
            'changes.*.id' => 'required|string',
            'changes.*.operation' => 'required|string|in:created,updated,deleted',
            'changes.*.model_name' => 'required|string',
            'changes.*.model_id' => 'required|string',
            'changes.*.data' => 'required',
        ];
    }
}

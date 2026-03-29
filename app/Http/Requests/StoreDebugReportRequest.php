<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDebugReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Allow if user is authenticated (already handled by middleware)
        return true;
    }

    public function rules(): array
    {
        return [
            'report_data' => 'required|json',
            'log_file' => 'required|file|mimes:txt,log|max:10240', // Max 10MB
        ];
    }

    public function messages(): array
    {
        return [
            'report_data.required' => 'Report data is required',
            'report_data.json' => 'Report data must be valid JSON',
            'log_file.required' => 'Log file is required',
            'log_file.file' => 'Log file must be a valid file',
            'log_file.mimes' => 'Log file must be a text or log file',
            'log_file.max' => 'Log file must not exceed 10MB',
        ];
    }

    /**
     * Get the decoded report data
     */
    public function getReportData(): array
    {
        return json_decode($this->input('report_data'), true) ?? [];
    }
}

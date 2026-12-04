<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UploadCandidateDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isProd = app()->isProduction();

        return [
            'doc_type' => 'required|string|max:60',
            'document_file' => ($isProd ? 'required' : 'nullable').'|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'file_name' => $isProd ? 'prohibited' : 'required_without:document_file|nullable|string|max:150',
            'simulate_blur' => $isProd ? 'prohibited' : 'boolean',
            'issue_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:issue_date',
            'metadata' => 'nullable|array',
            'metadata.degree_title' => 'nullable|string|max:120',
            'metadata.institution' => 'nullable|string|max:120',
            'metadata.passing_year' => 'nullable|integer|min:1960|max:2035',
            'metadata.attestation_status' => 'nullable|string|max:60',
            'metadata.employer_name' => 'nullable|string|max:120',
            'metadata.role_title' => 'nullable|string|max:120',
            'metadata.years_verified' => 'nullable|numeric|min:0|max:50',
            'metadata.passport_country' => 'nullable|string|max:60',
        ];
    }
}

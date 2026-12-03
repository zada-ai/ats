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
            'expiry_date' => 'nullable|date',
        ];
    }
}

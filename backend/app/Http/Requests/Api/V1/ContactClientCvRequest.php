<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ContactClientCvRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'contact_channel' => 'required|in:WhatsApp,Email,Phone Call',
            'contact_message' => 'required|string|max:600',
            'status' => 'nullable|in:Contacted,Shortlisted,Under Review',
        ];
    }
}

<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ReviewDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'verification_status' => 'required|in:Staff reviewed,Officially verified,Needs correction,Mismatch,Expired',
            'notes' => 'nullable|string|max:500',
        ];
    }
}

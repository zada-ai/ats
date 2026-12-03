<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class RequestCandidateOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => 'required_without:email|nullable|string|max:30',
            'email' => 'required_without:phone|nullable|email|max:120',
            'cnic_raw' => 'required|string|min:13|max:20',
            'channel' => 'nullable|in:WhatsApp,Email',
        ];
    }
}

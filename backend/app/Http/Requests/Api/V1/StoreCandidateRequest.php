<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreCandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name' => 'required|string|max:120',
            'father_name' => 'nullable|string|max:120',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:120',
            'preferred_trade' => 'required|string|max:80',
            'experience_years' => 'required|integer|min:0|max:45',
            'city' => 'required|string|max:60',
            'cnic_raw' => 'required|string|min:13|max:20',
            'passport_no' => 'nullable|string|max:20',
            'skills' => 'nullable|array',
            'preferred_countries' => 'nullable|array',
            'language' => 'nullable|in:en,ur',
            'whatsapp_opt_in' => 'boolean',
        ];
    }
}

<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreDemandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'beoe_permission_no' => 'nullable|string|max:60|unique:demands,beoe_permission_no',
            'employer_id' => 'nullable|exists:employers,id',
            'title' => 'required|string|max:140',
            'standardized_trade' => 'required|string|max:80',
            'country' => 'required|string|max:60',
            'city' => 'nullable|string|max:60',
            'quantity' => 'required|integer|min:1|max:1000',
            'salary' => 'required|string|max:60',
            'currency' => 'required|string|max:10',
            'required_skills' => 'required|array|min:1',
            'min_experience_years' => 'required|integer|min:0|max:20',
        ];
    }
}

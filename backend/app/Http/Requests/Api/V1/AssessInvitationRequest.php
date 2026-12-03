<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class AssessInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trade_test_score' => 'required|integer|min:0|max:100',
            'trade_test_notes' => 'nullable|string|max:400',
            'assessment_outcome' => 'required|in:Selected,Reserve,Further Assessment,Declined,Absent',
        ];
    }
}

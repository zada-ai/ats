<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class DecideApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => 'required|in:Shortlisted,On Hold,Not Selected,Reserve,Interview Scheduled',
            'reason' => 'required|string|max:300',
        ];
    }
}

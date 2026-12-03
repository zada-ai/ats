<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ShortlistCandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'candidate_id' => 'required|exists:candidates,id',
            'status' => 'required|in:Shortlisted,On Hold,Not Selected,Reserve,Interview Scheduled',
            'reason' => 'required|string|max:300',
            'match_score' => 'nullable|integer|min:0|max:100',
        ];
    }
}

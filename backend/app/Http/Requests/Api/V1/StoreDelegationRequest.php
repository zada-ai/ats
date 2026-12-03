<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreDelegationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:140',
            'demand_id' => 'required|exists:demands,id',
            'trade' => 'required|string|max:80',
            'target_vacancies' => 'required|integer|min:1',
            'invitation_target' => 'required|integer|min:1',
            'interview_capacity' => 'required|integer|min:1',
            'venue' => 'required|string|max:140',
            'event_date' => 'required|date',
        ];
    }
}

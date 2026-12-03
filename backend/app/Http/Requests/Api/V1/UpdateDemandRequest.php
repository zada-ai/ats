<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDemandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'local_status' => 'sometimes|in:Draft,Pending Verification,Active,Paused,Filled,Expired,Cancelled,Stale',
            'source_status' => 'sometimes|in:Pending Verification,Approved,Expired,Cancelled',
            'remaining_vacancies' => 'sometimes|integer|min:0|max:1000',
        ];
    }
}

<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProcessingCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'offer_status' => 'sometimes|in:Issued,Accepted,Declined',
            'medical_status' => 'sometimes|in:Pending,Fit,Unfit,Expired',
            'medical_ref' => 'sometimes|nullable|string|max:100',
            'visa_status' => 'sometimes|in:Not Started,In Progress,Issued,Rejected',
            'visa_ref' => 'sometimes|nullable|string|max:100',
            'protector_status' => 'sometimes|in:Not Started,In Progress,Cleared,Rejected',
            'protector_ref' => 'sometimes|nullable|string|max:100',
            'ticket_ref' => 'sometimes|nullable|string|max:100',
            'follow_up_notes' => 'sometimes|nullable|string|max:1000',
        ];
    }
}

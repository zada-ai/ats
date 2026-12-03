<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreFinanceTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'candidate_id' => 'nullable|exists:candidates,id',
            'demand_id' => 'nullable|exists:demands,id',
            'type' => 'required|in:Fee Schedule,Invoice,Receipt,Refund,API Spend',
            'category' => 'required|string|max:100',
            'description' => 'required|string|max:200',
            'amount_pkr' => 'required|numeric|min:1',
        ];
    }
}

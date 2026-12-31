<?php

namespace App\Http\Requests;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReferralCommissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'commission_status' => ['required', Rule::in(array_keys(Client::COMMISSION_STATUSES))],
            'commission_paid_date' => ['nullable', 'date'],
            'account_id' => ['nullable', 'integer', 'exists:finance_accounts,id'],
            'project_value' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'commission_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'commission_status.required' => 'Status komisi wajib dipilih.',
            'commission_proof.mimes' => 'Bukti komisi harus berupa JPG, PNG, atau PDF.',
        ];
    }
}

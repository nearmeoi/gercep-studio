<?php

namespace App\Http\Requests;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'source' => $this->input('source', Client::SOURCE_DIRECT),
            'status' => $this->input('status', Client::STATUS_BARU),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:160'],
            'needs_notes' => ['nullable', 'string', 'max:5000'],
            'prospective_project_name' => ['nullable', 'string', 'max:160'],
            'prospective_project_description' => ['nullable', 'string', 'max:5000'],
            'source' => ['required', Rule::in(array_keys(Client::SOURCES))],
            'status' => ['required', Rule::in(array_keys(Client::STATUSES))],
            'referred_by' => ['nullable', 'required_if:source,referral', 'string', 'max:120'],
            'commission_eligible_to' => ['nullable', 'required_if:source,referral', 'string', 'max:120'],
            'commission_rate' => ['nullable', 'required_if:source,referral', 'numeric', 'min:0', 'max:100'],
            'commission_status' => ['nullable', 'required_if:source,referral', Rule::in(array_keys(Client::COMMISSION_STATUSES))],
            'project_value' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'next_follow_up_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama klien wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'referred_by.required_if' => 'Nama perujuk wajib diisi untuk klien referral.',
            'commission_eligible_to.required_if' => 'Penerima komisi wajib diisi untuk klien referral.',
            'commission_rate.required_if' => 'Persentase komisi wajib diisi untuk klien referral.',
            'commission_status.required_if' => 'Status komisi wajib dipilih untuk klien referral.',
        ];
    }
}

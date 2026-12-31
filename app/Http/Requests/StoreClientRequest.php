<?php

namespace App\Http\Requests;

use App\Models\Client;
use App\Models\Relation;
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
        $this->merge(['source' => $this->input('source', Client::SOURCE_DIRECT)]);

        if ($this->input('source') !== Client::SOURCE_REFERRAL) {
            return;
        }

        $relation = $this->filled('relation_id') ? Relation::query()->find($this->input('relation_id')) : null;
        $referrer = $this->input('referred_by') ?: ($relation ? mb_substr($relation->full_name, 0, 120) : null);

        $this->merge([
            'referred_by' => $referrer,
            'commission_eligible_to' => $this->input('commission_eligible_to') ?: $referrer,
            'commission_rate' => $this->input('commission_rate') ?? 10,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:160'],
            'address' => ['nullable', 'string', 'max:500'],
            'needs_notes' => ['nullable', 'string', 'max:5000'],
            'interest' => ['nullable', Rule::in(array_keys(Client::INTERESTS))],
            'helped_before' => ['sometimes', 'boolean'],
            'source' => ['required', Rule::in(array_keys(Client::SOURCES))],
            'relation_id' => ['nullable', 'integer', 'exists:relations,id'],
            'referred_by' => ['nullable', 'required_if:source,referral', 'string', 'max:120'],
            'commission_eligible_to' => ['nullable', 'string', 'max:120'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'project_value' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'next_follow_up_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama klien wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'relation_id.exists' => 'Relasi yang dipilih tidak ditemukan.',
            'referred_by.required_if' => 'Pilih relasi atau tulis nama perujuknya.',
        ];
    }
}

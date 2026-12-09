<?php

namespace App\Http\Requests;

use App\Models\Relation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LogInteractionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'interaction_date' => ['required', 'date'],
            'interaction_type' => ['required', 'string', 'max:100'],
            'summary' => ['required', 'string', 'max:2000'],
            'next_followup_date' => ['nullable', 'date', 'after_or_equal:interaction_date'],
            'followup_status' => ['required', Rule::in(Relation::FOLLOWUP_STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'interaction_date.required' => 'Tanggal interaksi wajib diisi.',
            'interaction_type.required' => 'Bentuk interaksi wajib diisi.',
            'summary.required' => 'Ringkasan interaksi wajib diisi.',
            'followup_status.required' => 'Status follow-up wajib dipilih.',
        ];
    }
}

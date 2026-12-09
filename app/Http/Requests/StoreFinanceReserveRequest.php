<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFinanceReserveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isFinanceTeam();
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'finance_category_id' => [
                'required',
                'integer',
                Rule::exists('finance_categories', 'id')->where('kind', 'alokasi'),
            ],
            'label' => ['required', 'string', 'max:160'],
            'mode' => ['required', 'string', Rule::in(['persen', 'nominal'])],
            'percentage' => ['nullable', 'numeric', 'between:0,100', 'required_if:mode,persen'],
            'nominal' => ['nullable', 'integer', 'min:0', 'max:9999999999999', 'required_if:mode,nominal'],
            'entry_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        if ($this->has('nominal')) {
            $digits = preg_replace('/[^\d]/', '', (string) $this->input('nominal'));
            $payload['nominal'] = $digits === '' ? null : (int) $digits;
        }

        if ($this->has('percentage') && $this->input('percentage') !== '') {
            $payload['percentage'] = str_replace(',', '.', (string) $this->input('percentage'));
        }

        if ($this->has('label')) {
            $payload['label'] = trim((string) $this->input('label'));
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    public function messages(): array
    {
        return [
            'finance_category_id.exists' => 'Pilih kategori cadangan yang valid.',
            'percentage.required_if' => 'Isi persentase cadangan.',
            'nominal.required_if' => 'Isi nominal cadangan.',
        ];
    }
}

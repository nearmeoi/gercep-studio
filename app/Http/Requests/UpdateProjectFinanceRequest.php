<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectFinanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isFinanceTeam();
    }

    public function rules(): array
    {
        return [
            'nilai_kontrak' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'finance_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $digits = preg_replace('/[^\d]/', '', (string) $this->input('nilai_kontrak'));

        $this->merge([
            'nilai_kontrak' => $digits === '' ? 0 : (int) $digits,
            'finance_notes' => $this->filled('finance_notes') ? trim((string) $this->input('finance_notes')) : null,
        ]);
    }

    public function messages(): array
    {
        return [
            'nilai_kontrak.integer' => 'Nilai kontrak harus berupa angka rupiah bulat.',
            'nilai_kontrak.max' => 'Nilai kontrak terlalu besar.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectFinanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'contract_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'amount_received' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'cost_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'contract_value' => $this->input('contract_value', 0),
            'amount_received' => $this->input('amount_received', 0),
            'cost_value' => $this->input('cost_value', 0),
        ]);
    }

    public function messages(): array
    {
        return [
            'contract_value.numeric' => 'Nilai kontrak harus berupa angka.',
            'amount_received.numeric' => 'Jumlah diterima harus berupa angka.',
            'cost_value.numeric' => 'Biaya proyek harus berupa angka.',
        ];
    }
}

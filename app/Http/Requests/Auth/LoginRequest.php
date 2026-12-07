<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'employee_code' => strtoupper(trim((string) $this->input('employee_code'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'employee_code' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_code.required' => 'Kode karyawan wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ];
    }

    public function attributes(): array
    {
        return [
            'employee_code' => 'Kode Karyawan',
            'password' => 'Password',
        ];
    }
}

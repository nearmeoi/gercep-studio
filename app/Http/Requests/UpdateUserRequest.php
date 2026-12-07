<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDirector() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'employee_code' => strtoupper(trim((string) $this->input('employee_code'))),
            'email' => strtolower(trim((string) $this->input('email'))),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        /** @var User $user */
        $user = $this->route('user');

        return [
            'employee_code' => ['required', 'string', 'max:20', 'regex:/^[A-Z]{2,6}-\d{3}$/', Rule::unique('users', 'employee_code')->ignore($user->id)],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_code.regex' => 'Format kode karyawan harus seperti KRY-001 atau DIR-001.',
            'employee_code.unique' => 'Kode karyawan sudah digunakan.',
            'email.unique' => 'Email sudah terdaftar.',
        ];
    }
}

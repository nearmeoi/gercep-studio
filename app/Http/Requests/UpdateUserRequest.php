<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target instanceof User && $this->user()?->can('update', $target) === true;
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
            'role' => ['required', Rule::in($this->allowedRoles())],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_code.regex' => 'Format kode karyawan harus seperti KRY-001, DIR-001, atau SUP-001.',
            'employee_code.unique' => 'Kode karyawan sudah digunakan.',
            'email.unique' => 'Email sudah terdaftar.',
            'role.in' => 'Anda tidak dapat menetapkan role tersebut.',
        ];
    }

    private function allowedRoles(): array
    {
        if ($this->user()?->isSuperadmin()) {
            return array_keys(User::ROLES);
        }

        return array_values(array_diff(array_keys(User::ROLES), [User::ROLE_SUPERADMIN]));
    }
}

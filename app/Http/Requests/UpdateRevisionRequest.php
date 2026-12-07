<?php

namespace App\Http\Requests;

use App\Models\Revision;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(array_keys(Revision::STATUSES))],
            'response_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status revisi wajib dipilih.',
            'status.in' => 'Status revisi tidak valid.',
            'response_note.max' => 'Catatan respons maksimal 2.000 karakter.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFollowUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'follow_up_date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['required', 'string', 'max:5000'],
            'next_follow_up_date' => ['nullable', 'date', 'after_or_equal:follow_up_date'],
            'status' => ['required', Rule::in(array_keys(Client::STATUSES))],
        ];
    }

    public function messages(): array
    {
        return [
            'follow_up_date.before_or_equal' => 'Tanggal follow-up tidak boleh di masa depan.',
            'next_follow_up_date.after_or_equal' => 'Tanggal follow-up berikutnya harus setelah tanggal follow-up.',
            'note.required' => 'Catatan follow-up wajib diisi.',
        ];
    }
}

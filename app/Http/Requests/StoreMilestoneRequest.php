<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMilestoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'due_date' => ['nullable', 'date'],
            'amount' => ['nullable', 'integer', 'min:0', 'max:9999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Nama tahap wajib diisi.',
        ];
    }

    /**
     * Nilai termin hanya diterima dari tim keuangan.
     *
     * @return array<string, mixed>
     */
    public function stageData(): array
    {
        $data = $this->safe()->only(['title', 'due_date']);

        if ($this->user()->isFinanceTeam() && $this->has('amount')) {
            $data['amount'] = $this->validated('amount') ?: null;
        }

        return $data;
    }
}

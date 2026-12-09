<?php

namespace App\Http\Requests;

use App\Models\Relation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRelationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'introduction_source' => $this->input('introduction_source') ?: Relation::INTRODUCTION_SOURCES[0],
            'relation_category' => $this->input('relation_category') ?: Relation::CATEGORIES[1],
            'closeness_level' => $this->input('closeness_level') ?: Relation::CLOSENESS_LEVELS[2],
            'followup_status' => $this->input('followup_status') ?: Relation::FOLLOWUP_STATUSES[1],
        ]);
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:160'],
            'nickname' => ['nullable', 'string', 'max:100'],
            'company' => ['nullable', 'string', 'max:160'],
            'position' => ['nullable', 'string', 'max:160'],
            'industry_expertise' => ['nullable', 'string', 'max:160'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'email_linkedin' => ['nullable', 'string', 'max:160'],
            'introduction_source' => ['required', Rule::in(Relation::INTRODUCTION_SOURCES)],
            'relation_category' => ['required', Rule::in(Relation::CATEGORIES)],
            'identified_needs' => ['nullable', 'string', 'max:5000'],
            'closeness_level' => ['required', Rule::in(Relation::CLOSENESS_LEVELS)],
            'last_interaction_date' => ['nullable', 'date'],
            'last_interaction_type' => ['nullable', 'string', 'max:100'],
            'next_followup_date' => ['nullable', 'date'],
            'followup_status' => ['required', Rule::in(Relation::FOLLOWUP_STATUSES)],
            'personal_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.required' => 'Nama lengkap relasi wajib diisi.',
            'introduction_source.required' => 'Sumber kenal wajib dipilih.',
            'relation_category.required' => 'Kategori relasi wajib dipilih.',
            'closeness_level.required' => 'Tingkat kedekatan wajib dipilih.',
            'followup_status.required' => 'Status follow-up wajib dipilih.',
        ];
    }
}

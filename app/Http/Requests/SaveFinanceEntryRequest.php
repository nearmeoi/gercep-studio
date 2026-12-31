<?php

namespace App\Http\Requests;

use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveFinanceEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        if ($project !== null) {
            return $this->user() !== null && $this->user()->can('updateFinance', $project);
        }

        return $this->user() !== null && $this->user()->isFinanceTeam();
    }

    public function rules(): array
    {
        return [
            'project_id' => ['nullable', 'integer', 'exists:projects,id', 'required_if:type,'.FinanceEntry::TYPE_ALOKASI],
            'type' => ['required', 'string', Rule::in(array_keys(FinanceEntry::TYPES))],
            'finance_category_id' => ['nullable', 'integer', 'exists:finance_categories,id'],
            'label' => ['required', 'string', 'max:160'],
            'nominal' => ['nullable', 'integer', 'min:0', 'max:9999999999999', 'required_without:percentage'],
            'entry_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'user_id' => ['nullable', 'integer', 'exists:users,id', 'prohibited_unless:type,'.FinanceEntry::TYPE_KELUAR],
            'account_id' => ['nullable', 'integer', 'exists:finance_accounts,id'],
            'proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'percentage' => ['nullable', 'numeric', 'between:0,100', 'prohibited_unless:type,'.FinanceEntry::TYPE_ALOKASI],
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

        // Keterangan boleh dikosongkan; nama kategorinya sudah cukup menjelaskan.
        if ($this->has('label')) {
            $payload['label'] = trim((string) $this->input('label'))
                ?: FinanceCategory::query()->whereKey($this->integer('finance_category_id'))->value('name');
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    public function messages(): array
    {
        return [
            'label.required' => 'Pilih kategori, atau tulis keterangannya.',
            'nominal.required_without' => 'Isi nominal atau persentase cadangan.',
            'nominal.integer' => 'Nominal harus berupa angka rupiah bulat.',
            'proof.mimes' => 'Bukti harus berupa PDF atau gambar.',
            'proof.max' => 'Ukuran bukti maksimal 5 MB.',
            'project_id.required_if' => 'Cadangan harus terhubung ke proyek agar nominalnya bisa dihitung.',
            'percentage.prohibited_unless' => 'Persentase hanya dipakai untuk entri alokasi/cadangan.',
            'user_id.prohibited_unless' => 'Anggota tim hanya dapat dipilih untuk pengeluaran gaji.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\ProjectDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'category' => ['required', Rule::in(array_keys(ProjectDocument::CATEGORIES))],
            'title' => ['required', 'string', 'max:160'],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,webp'],
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => 'Kategori dokumen wajib dipilih.',
            'title.required' => 'Judul dokumen wajib diisi.',
            'file.required' => 'Berkas dokumen wajib diunggah.',
            'file.max' => 'Ukuran berkas maksimal 10 MB.',
            'file.mimes' => 'Format berkas harus PDF, Word, Excel, atau gambar.',
        ];
    }
}

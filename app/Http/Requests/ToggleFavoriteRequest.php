<?php

namespace App\Http\Requests;

use App\Models\UserFavorite;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ToggleFavoriteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'path' => [
                'required',
                'string',
                'max:500',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! str_starts_with($value, '/') || str_starts_with($value, '//')) {
                        $fail('Alamat favorit harus berupa halaman internal.');

                        return;
                    }

                    if (str_contains($value, '\\') || preg_match('/[\x00-\x1F\x7F]/', $value)) {
                        $fail('Alamat favorit tidak valid.');

                        return;
                    }

                    $parts = parse_url($value);

                    if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
                        $fail('Alamat favorit harus berupa halaman internal.');
                    }
                },
            ],
            'label' => ['required', 'string', 'max:80'],
            'icon' => ['nullable', 'string', Rule::in(UserFavorite::ICONS)],
        ];
    }

    public function messages(): array
    {
        return [
            'path.required' => 'Alamat halaman wajib diisi.',
            'path.max' => 'Alamat halaman terlalu panjang.',
            'label.required' => 'Nama favorit wajib diisi.',
            'label.max' => 'Nama favorit maksimal 80 karakter.',
            'icon.in' => 'Ikon favorit tidak dikenal.',
        ];
    }
}

<?php

namespace App\Models\Concerns;

use Illuminate\Support\Collection;

/**
 * Rincian barang/jasa pada tagihan dan penawaran. Total selalu dihitung ulang
 * di server saat menyimpan, tidak pernah diambil dari formulir.
 */
trait HasLineItems
{
    protected static function bootHasLineItems(): void
    {
        static::saving(function (self $document): void {
            $document->items = collect($document->items ?? [])
                ->map(fn (array $item): array => [
                    'description' => trim((string) $item['description']),
                    'quantity' => round((float) $item['quantity'], 2),
                    'price' => (int) $item['price'],
                ])
                ->values()
                ->all();

            $document->total = $document->lines()->sum('subtotal');
        });
    }

    /**
     * @return Collection<int, array{description: string, quantity: float, price: int, subtotal: int}>
     */
    public function lines(): Collection
    {
        return collect($this->items ?? [])->map(fn (array $item): array => $item + [
            'subtotal' => (int) round((float) $item['quantity'] * (int) $item['price']),
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function lineItemRules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'items.*.price' => ['required', 'integer', 'min:0', 'max:9999999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function lineItemMessages(): array
    {
        return [
            'items.required' => 'Isi minimal satu rincian.',
            'items.*.description.required' => 'Uraian pada setiap baris wajib diisi.',
            'items.*.quantity.*' => 'Jumlah pada setiap baris harus lebih dari nol.',
            'items.*.price.*' => 'Harga pada setiap baris harus berupa rupiah bulat.',
        ];
    }
}

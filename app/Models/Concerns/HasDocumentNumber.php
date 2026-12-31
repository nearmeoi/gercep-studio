<?php

namespace App\Models\Concerns;

/**
 * Nomor dokumen berurutan per tahun, misalnya INV-2026-001. Model pemakai
 * menentukan awalannya lewat konstanta NUMBER_PREFIX.
 */
trait HasDocumentNumber
{
    protected static function bootHasDocumentNumber(): void
    {
        static::creating(function (self $document): void {
            $document->number ??= static::nextNumber();
        });
    }

    public static function nextNumber(?string $year = null): string
    {
        $prefix = static::NUMBER_PREFIX.'-'.($year ?? now()->format('Y')).'-';

        $last = static::query()
            ->whereLike('number', $prefix.'%')
            ->pluck('number')
            ->map(fn (string $number): int => (int) substr($number, strlen($prefix)))
            ->max() ?? 0;

        return sprintf('%s%03d', $prefix, $last + 1);
    }
}

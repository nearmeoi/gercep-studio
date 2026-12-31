<?php

namespace App\Support;

final class Rupiah
{
    public static function format(int|float|null $amount): string
    {
        $amount = (int) round((float) $amount);

        return ($amount < 0 ? '-' : '').'Rp '.number_format(abs($amount), 0, ',', '.');
    }

    public static function short(int|float|null $amount): string
    {
        $amount = (int) round((float) $amount);

        if ($amount < 0) {
            return '-'.self::short(-$amount);
        }

        if ($amount >= 1_000_000_000) {
            return 'Rp '.rtrim(rtrim(number_format($amount / 1_000_000_000, 1, ',', '.'), '0'), ',').' M';
        }

        if ($amount >= 1_000_000) {
            return 'Rp '.rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', '.'), '0'), ',').' jt';
        }

        return self::format($amount);
    }

    /** Angka dalam kata untuk kwitansi: 1250000 menjadi "satu juta dua ratus lima puluh ribu". */
    public static function words(int $amount): string
    {
        $units = ['nol', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        $join = fn (int $base, string $name): string => self::words(intdiv($amount, $base)).' '.$name
            .($amount % $base > 0 ? ' '.self::words($amount % $base) : '');

        return match (true) {
            $amount < 0 => 'minus '.self::words(-$amount),
            $amount < 12 => $units[$amount],
            $amount < 20 => $units[$amount - 10].' belas',
            $amount < 100 => $join(10, 'puluh'),
            $amount < 200 => trim('seratus '.($amount > 100 ? self::words($amount - 100) : '')),
            $amount < 1_000 => $join(100, 'ratus'),
            $amount < 2_000 => trim('seribu '.($amount > 1_000 ? self::words($amount - 1_000) : '')),
            $amount < 1_000_000 => $join(1_000, 'ribu'),
            $amount < 1_000_000_000 => $join(1_000_000, 'juta'),
            $amount < 1_000_000_000_000 => $join(1_000_000_000, 'miliar'),
            default => $join(1_000_000_000_000, 'triliun'),
        };
    }

    public static function input(int|float|null $amount): int
    {
        return max(0, (int) round((float) $amount));
    }
}

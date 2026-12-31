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

    public static function input(int|float|null $amount): int
    {
        return max(0, (int) round((float) $amount));
    }
}

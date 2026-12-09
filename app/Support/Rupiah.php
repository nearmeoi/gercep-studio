<?php

namespace App\Support;

final class Rupiah
{
    public static function format(int|float|null $amount): string
    {
        return 'Rp '.number_format((int) round((float) $amount), 0, ',', '.');
    }

    public static function short(int|float|null $amount): string
    {
        $amount = (int) round((float) $amount);

        if (abs($amount) >= 1_000_000_000) {
            return 'Rp '.rtrim(rtrim(number_format($amount / 1_000_000_000, 1, ',', '.'), '0'), ',').' M';
        }

        if (abs($amount) >= 1_000_000) {
            return 'Rp '.rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', '.'), '0'), ',').' jt';
        }

        return self::format($amount);
    }

    public static function input(int|float|null $amount): int
    {
        return max(0, (int) round((float) $amount));
    }
}

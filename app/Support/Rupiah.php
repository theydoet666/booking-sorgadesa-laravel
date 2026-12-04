<?php

namespace App\Support;

final class Rupiah
{
    public static function format(int|float|string $amount): string
    {
        $numeric = (float) $amount;

        return number_format($numeric, 0, ',', '.');
    }

    public static function formatRp(int|float|string $amount): string
    {
        return 'Rp '.self::format($amount);
    }
}

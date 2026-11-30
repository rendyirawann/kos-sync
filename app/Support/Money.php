<?php

namespace App\Support;

/**
 * Format nominal Rupiah.
 */
class Money
{
    /** 1500000 → "Rp1.500.000". */
    public static function idr(int|float|null $amount): string
    {
        return 'Rp' . number_format((float) ($amount ?? 0), 0, ',', '.');
    }

    /** 1500000 → "1,5 jt" untuk tampilan ringkas. */
    public static function short(int|float|null $amount): string
    {
        $amount = (float) ($amount ?? 0);

        return match (true) {
            $amount >= 1_000_000 => rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', '.'), '0'), ',') . ' jt',
            $amount >= 1_000 => rtrim(rtrim(number_format($amount / 1_000, 1, ',', '.'), '0'), ',') . ' rb',
            default => number_format($amount, 0, ',', '.'),
        };
    }
}

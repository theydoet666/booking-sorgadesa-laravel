<?php

namespace App\Support;

use App\Enums\SumberBooking;
use Illuminate\Support\Str;

final class KodeGenerator
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function randomAlnum(int $length): string
    {
        $chars = '';
        $max = strlen(self::ALPHABET) - 1;

        for ($i = 0; $i < $length; $i++) {
            $chars .= self::ALPHABET[random_int(0, $max)];
        }

        return $chars;
    }

    /**
     * Format kode booking sesuai BR-16:
     * - Landing Page / Terjadwal: BK-YYYYMMDD-XXXXXXXX (8 karakter acak)
     * - Admin: BK-YYYYMMDD-XXXX (4 karakter acak)
     */
    public static function booking(string $tanggal, SumberBooking $source): string
    {
        $datePart = str_replace('-', '', substr($tanggal, 0, 10));
        $length = $source === SumberBooking::Admin ? 4 : 8;

        return "BK-{$datePart}-".self::randomAlnum($length);
    }

    public static function jadwal(): string
    {
        return 'SCH-'.self::randomAlnum(6);
    }

    public static function transaksi(string $tanggal): string
    {
        $datePart = str_replace('-', '', substr($tanggal, 0, 10));

        return "TRX-{$datePart}-".self::randomAlnum(4);
    }

    public static function produk(int $nextNumber): string
    {
        return 'PRD-'.Str::padLeft((string) $nextNumber, 4, '0');
    }

    public static function user(int $nextNumber): string
    {
        return 'USR-'.Str::padLeft((string) $nextNumber, 2, '0');
    }
}

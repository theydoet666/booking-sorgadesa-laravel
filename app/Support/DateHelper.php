<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

final class DateHelper
{
    /** @var array<int, string> */
    public const HARI = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    /** @var array<int, string> */
    public const BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public static function toCarbon(CarbonInterface|string $tanggal): Carbon
    {
        if ($tanggal instanceof CarbonInterface) {
            return Carbon::instance($tanggal)->timezone('Asia/Makassar');
        }

        return Carbon::parse($tanggal, 'Asia/Makassar');
    }

    public static function hariIndonesia(CarbonInterface|string $tanggal): string
    {
        $date = self::toCarbon($tanggal);

        return self::HARI[$date->dayOfWeek];
    }

    /**
     * Format panjang Indonesia, mis. "Kamis, 3 Desember 2026".
     */
    public static function formatTanggalPanjang(CarbonInterface|string $tanggal): string
    {
        $date = self::toCarbon($tanggal);
        $hari = self::HARI[$date->dayOfWeek];
        $bulan = self::BULAN[$date->month];

        return "{$hari}, {$date->day} {$bulan} {$date->year}";
    }

    /**
     * Format pendek Indonesia, mis. "3 Des 2026".
     */
    public static function formatTanggalPendek(CarbonInterface|string $tanggal): string
    {
        $date = self::toCarbon($tanggal);
        $bulanPendek = substr(self::BULAN[$date->month], 0, 3);

        return "{$date->day} {$bulanPendek} {$date->year}";
    }
}

<?php

namespace App\Support;

use InvalidArgumentException;

final class TimeSlots
{
    public const STEP = 30;

    public static function toMinutes(string $hhmm): int
    {
        if (! preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $hhmm)) {
            throw new InvalidArgumentException('Format jam tidak valid.');
        }

        [$h, $m] = array_map('intval', explode(':', substr($hhmm, 0, 5)));

        if ($h > 23 || $m > 59) {
            throw new InvalidArgumentException('Nilai jam atau menit tidak valid.');
        }

        return $h * 60 + $m;
    }

    public static function toHhmm(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    public static function isStep30(string $hhmm): bool
    {
        try {
            return self::toMinutes($hhmm) % self::STEP === 0;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * Awal tiap slot 30 menit pada [mulai, selesai).
     * Contoh: 18:00–19:30 → ['18:00', '18:30', '19:00'].
     *
     * @return list<string>
     */
    public static function between(string $mulai, string $selesai): array
    {
        $a = self::toMinutes($mulai);
        $b = self::toMinutes($selesai);

        if ($b <= $a || $a % self::STEP !== 0 || $b % self::STEP !== 0) {
            throw new InvalidArgumentException('Jam harus kelipatan 30 menit dan jam selesai lebih besar dari jam mulai.');
        }

        return array_map(
            static fn (int $m): string => self::toHhmm($m),
            range($a, $b - self::STEP, self::STEP)
        );
    }

    public static function durationHours(string $mulai, string $selesai): float
    {
        $a = self::toMinutes($mulai);
        $b = self::toMinutes($selesai);

        if ($b <= $a) {
            throw new InvalidArgumentException('Jam selesai harus lebih besar dari jam mulai.');
        }

        return ($b - $a) / 60;
    }
}

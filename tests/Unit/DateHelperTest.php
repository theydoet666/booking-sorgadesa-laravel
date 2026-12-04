<?php

use App\Support\DateHelper;

test('DateHelper memformat hari dan tanggal panjang Indonesia', function () {
    expect(DateHelper::hariIndonesia('2026-12-03'))->toBe('Kamis');
    expect(DateHelper::formatTanggalPanjang('2026-12-03'))->toBe('Kamis, 3 Desember 2026');
});

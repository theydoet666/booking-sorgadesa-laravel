<?php

use App\Enums\SumberBooking;
use App\Support\KodeGenerator;

test('KodeGenerator booking mengikuti format BR-16', function () {
    $landing = KodeGenerator::booking('2026-12-10', SumberBooking::LandingPage);
    $terjadwal = KodeGenerator::booking('2026-12-10', SumberBooking::Terjadwal);
    $admin = KodeGenerator::booking('2026-12-10', SumberBooking::Admin);

    expect($landing)->toMatch('/^BK-20261210-[A-Z0-9]{8}$/');
    expect($terjadwal)->toMatch('/^BK-20261210-[A-Z0-9]{8}$/');
    expect($admin)->toMatch('/^BK-20261210-[A-Z0-9]{4}$/');
});

test('KodeGenerator booking menghasilkan kode unik pada 1000 percobaan', function () {
    $codes = [];
    for ($i = 0; $i < 1000; $i++) {
        $codes[] = KodeGenerator::booking('2026-12-10', SumberBooking::LandingPage);
    }

    expect(count(array_unique($codes)))->toBe(1000);
});

test('KodeGenerator jadwal, transaksi, produk, dan user sesuai format', function () {
    expect(KodeGenerator::jadwal())->toMatch('/^SCH-[A-Z0-9]{6}$/');
    expect(KodeGenerator::transaksi('2026-12-10'))->toMatch('/^TRX-20261210-[A-Z0-9]{4}$/');
    expect(KodeGenerator::produk(1))->toBe('PRD-0001');
    expect(KodeGenerator::user(1))->toBe('USR-01');
});

<?php

use App\Enums\StatusAkun;
use App\Enums\StatusLapangan;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\BookingTerjadwal;
use App\Models\Lapangan;
use App\Models\Produk;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('UNIQUE uq_slot menolak slot kembar pada lapangan, tanggal, dan jam_slot sama', function () {
    $lapangan = Lapangan::factory()->create();
    $b1 = Booking::factory()->create(['lapangan_id' => $lapangan->id]);
    $b2 = Booking::factory()->create(['lapangan_id' => $lapangan->id]);

    BookingSlot::query()->create([
        'booking_id' => $b1->id,
        'lapangan_id' => $lapangan->id,
        'tanggal' => '2026-12-10',
        'jam_slot' => '18:00:00',
    ]);

    expect(fn () => BookingSlot::query()->create([
        'booking_id' => $b2->id,
        'lapangan_id' => $lapangan->id,
        'tanggal' => '2026-12-10',
        'jam_slot' => '18:00:00',
    ]))->toThrow(QueryException::class);
});

test('CHECK chk_booking_jam menolak jam_selesai <= jam_mulai', function () {
    $lapangan = Lapangan::factory()->create();

    expect(fn () => Booking::factory()->create([
        'lapangan_id' => $lapangan->id,
        'jam_mulai' => '19:00:00',
        'jam_selesai' => '18:00:00',
    ]))->toThrow(QueryException::class);
});

test('FK RESTRICT menolak penghapusan lapangan yang memiliki booking', function () {
    $lapangan = Lapangan::factory()->create();
    Booking::factory()->create(['lapangan_id' => $lapangan->id]);

    expect(fn () => $lapangan->delete())->toThrow(QueryException::class);
});

test('FK RESTRICT menolak penghapusan lapangan yang memiliki jadwal rutin', function () {
    $lapangan = Lapangan::factory()->create();
    BookingTerjadwal::factory()->create(['lapangan_id' => $lapangan->id]);

    expect(fn () => $lapangan->delete())->toThrow(QueryException::class);
});

test('UNIQUE uq_booking_jadwal_tanggal menolak duplikat tetapi mengizinkan banyak NULL', function () {
    $lapangan = Lapangan::factory()->create();
    $jadwal = BookingTerjadwal::factory()->create(['lapangan_id' => $lapangan->id]);

    // Banyak NULL pada tanggal sama diperbolehkan
    Booking::factory()->create([
        'lapangan_id' => $lapangan->id,
        'tanggal' => '2026-12-10',
        'booking_terjadwal_id' => null,
    ]);
    Booking::factory()->create([
        'lapangan_id' => $lapangan->id,
        'tanggal' => '2026-12-10',
        'booking_terjadwal_id' => null,
    ]);

    // Pasangan (booking_terjadwal_id, tanggal) pertama sukses
    Booking::factory()->create([
        'lapangan_id' => $lapangan->id,
        'tanggal' => '2026-12-10',
        'booking_terjadwal_id' => $jadwal->id,
    ]);

    // Pasangan duplikat ditolak
    expect(fn () => Booking::factory()->create([
        'lapangan_id' => $lapangan->id,
        'tanggal' => '2026-12-10',
        'booking_terjadwal_id' => $jadwal->id,
    ]))->toThrow(QueryException::class);
});

test('stok produk tidak dapat bernilai negatif pada MySQL', function () {
    expect(fn () => Produk::factory()->create(['stok' => -1]))
        ->toThrow(QueryException::class);
});

test('Lapangan isClosedOn mengevaluasi Aktif, Non-Aktif, dan rentang Maintenance sesuai BR-07', function () {
    $aktif = new Lapangan(['status' => StatusLapangan::Aktif]);
    expect($aktif->isClosedOn('2026-12-10'))->toBeFalse();

    $nonAktif = new Lapangan(['status' => StatusLapangan::NonAktif]);
    expect($nonAktif->isClosedOn('2026-12-10'))->toBeTrue();

    $maintNoDates = new Lapangan([
        'status' => StatusLapangan::Maintenance,
        'tanggal_tutup_mulai' => null,
        'tanggal_tutup_selesai' => null,
    ]);
    expect($maintNoDates->isClosedOn('2026-12-10'))->toBeTrue();

    $maintRange = new Lapangan([
        'status' => StatusLapangan::Maintenance,
        'tanggal_tutup_mulai' => '2026-12-10',
        'tanggal_tutup_selesai' => '2026-12-12',
    ]);
    expect($maintRange->isClosedOn('2026-12-09'))->toBeFalse();
    expect($maintRange->isClosedOn('2026-12-10'))->toBeTrue();
    expect($maintRange->isClosedOn('2026-12-11'))->toBeTrue();
    expect($maintRange->isClosedOn('2026-12-12'))->toBeTrue();
    expect($maintRange->isClosedOn('2026-12-13'))->toBeFalse();

    $maintStartOnly = new Lapangan([
        'status' => StatusLapangan::Maintenance,
        'tanggal_tutup_mulai' => '2026-12-10',
        'tanggal_tutup_selesai' => null,
    ]);
    expect($maintStartOnly->isClosedOn('2026-12-09'))->toBeFalse();
    expect($maintStartOnly->isClosedOn('2026-12-10'))->toBeTrue();
    expect($maintStartOnly->isClosedOn('2026-12-20'))->toBeTrue();
});

test('BookingTerjadwal appliesOn mengevaluasi hari, Setiap Hari, periode, dan status', function () {
    // 2026-12-07 adalah Senin, 2026-12-09 adalah Rabu, 2026-12-10 adalah Kamis
    $jadwal = new BookingTerjadwal([
        'hari' => 'Senin,Rabu',
        'tanggal_mulai_periode' => '2026-12-01',
        'tanggal_akhir_periode' => '2026-12-15',
        'status' => StatusAkun::Aktif,
    ]);

    expect($jadwal->appliesOn('2026-12-07'))->toBeTrue();
    expect($jadwal->appliesOn('2026-12-09'))->toBeTrue();
    expect($jadwal->appliesOn('2026-12-10'))->toBeFalse();
    expect($jadwal->appliesOn('2026-11-30'))->toBeFalse();
    expect($jadwal->appliesOn('2026-12-21'))->toBeFalse();

    $setiapHari = new BookingTerjadwal([
        'hari' => 'Setiap Hari',
        'tanggal_mulai_periode' => '2026-12-01',
        'tanggal_akhir_periode' => null,
        'status' => StatusAkun::Aktif,
    ]);
    expect($setiapHari->appliesOn('2026-12-10'))->toBeTrue();

    $nonaktif = new BookingTerjadwal([
        'hari' => 'Setiap Hari',
        'tanggal_mulai_periode' => '2026-12-01',
        'tanggal_akhir_periode' => null,
        'status' => StatusAkun::Nonaktif,
    ]);
    expect($nonaktif->appliesOn('2026-12-10'))->toBeFalse();
});

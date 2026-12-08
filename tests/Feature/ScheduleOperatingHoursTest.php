<?php

use App\Models\BookingTerjadwal;
use App\Models\Lapangan;
use App\Models\User;
use App\Services\RecurringBookingGenerator;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(SettingService::class)->saveMany([
        'jam_buka' => '08:00',
        'jam_tutup' => '22:00',
    ]);
});

test('jadwal rutin menolak jam mulai sebelum jam_buka (BR-02)', function () {
    $admin = User::factory()->admin()->create();
    $lapangan = Lapangan::factory()->create();

    $this->actingAs($admin)->post('/admin/schedules', [
        'nama_member' => 'Member A',
        'no_hp' => '081234567890',
        'lapangan_id' => $lapangan->id,
        'hari' => 'Senin',
        'jam_mulai' => '07:00',
        'jam_selesai' => '09:00',
        'tanggal_mulai_periode' => now('Asia/Makassar')->toDateString(),
    ])->assertSessionHasErrors('jam_mulai');

    expect(BookingTerjadwal::query()->count())->toBe(0);
});

test('jadwal rutin menolak jam selesai setelah jam_tutup (BR-02)', function () {
    $admin = User::factory()->admin()->create();
    $lapangan = Lapangan::factory()->create();

    $this->actingAs($admin)->post('/admin/schedules', [
        'nama_member' => 'Member A',
        'no_hp' => '081234567890',
        'lapangan_id' => $lapangan->id,
        'hari' => 'Senin',
        'jam_mulai' => '21:00',
        'jam_selesai' => '23:00',
        'tanggal_mulai_periode' => now('Asia/Makassar')->toDateString(),
    ])->assertSessionHasErrors('jam_selesai');

    expect(BookingTerjadwal::query()->count())->toBe(0);
});

test('jadwal rutin pada batas jam operasional diterima', function () {
    $admin = User::factory()->admin()->create();
    $lapangan = Lapangan::factory()->create();

    $this->actingAs($admin)->post('/admin/schedules', [
        'nama_member' => 'Member A',
        'no_hp' => '081234567890',
        'lapangan_id' => $lapangan->id,
        'hari' => 'Senin',
        'jam_mulai' => '08:00',
        'jam_selesai' => '22:00',
        'tanggal_mulai_periode' => now('Asia/Makassar')->toDateString(),
    ])->assertRedirect('/admin/schedules');

    expect(BookingTerjadwal::query()->count())->toBe(1);
});

test('generator melewati jadwal lama di luar jam operasional tanpa menghentikan batch', function () {
    $today = now('Asia/Makassar')->startOfDay();

    $lapanganTidakValid = Lapangan::factory()->create(['kode_lapangan' => 'LAP-INV']);
    $lapanganValid = Lapangan::factory()->create(['kode_lapangan' => 'LAP-VAL']);

    BookingTerjadwal::factory()->create([
        'lapangan_id' => $lapanganTidakValid->id,
        'hari' => 'Setiap Hari',
        'jam_mulai' => '06:00:00',
        'jam_selesai' => '07:00:00',
        'tanggal_mulai_periode' => $today->toDateString(),
        'tanggal_akhir_periode' => null,
    ]);

    BookingTerjadwal::factory()->create([
        'lapangan_id' => $lapanganValid->id,
        'hari' => 'Setiap Hari',
        'jam_mulai' => '18:00:00',
        'jam_selesai' => '20:00:00',
        'tanggal_mulai_periode' => $today->toDateString(),
        'tanggal_akhir_periode' => null,
    ]);

    $result = app(RecurringBookingGenerator::class)->generate(7);

    expect($result->dibuat)->toBe(7)
        ->and($result->dilewati)->toBe(7);
});

test('perintah schedules:generate tetap sukses meski ada jadwal tidak valid', function () {
    $lapangan = Lapangan::factory()->create();

    BookingTerjadwal::factory()->create([
        'lapangan_id' => $lapangan->id,
        'hari' => 'Setiap Hari',
        'jam_mulai' => '06:00:00',
        'jam_selesai' => '07:00:00',
        'tanggal_mulai_periode' => now('Asia/Makassar')->toDateString(),
        'tanggal_akhir_periode' => null,
    ]);

    $this->artisan('schedules:generate', ['--days' => 7])->assertSuccessful();
});

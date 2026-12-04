<?php

use App\Enums\LogKategori;
use App\Enums\StatusAkun;
use App\Enums\SumberBooking;
use App\Models\Booking;
use App\Models\BookingTerjadwal;
use App\Models\Lapangan;
use App\Models\LogAktivitas;
use App\Models\Member;
use App\Models\User;
use App\Services\BookingService;
use App\Services\DTO\NewBooking;
use App\Services\RecurringBookingGenerator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // 2026-12-07 adalah Senin
    Carbon::setTestNow(Carbon::parse('2026-12-07 08:00:00', 'Asia/Makassar'));
});

afterEach(function () {
    Carbon::setTestNow();
});

test('generate 30 hari untuk jadwal Senin menghasilkan tepat jumlah Senin dan idempoten saat dijalankan ulang (BR-20..24)', function () {
    $admin = User::factory()->admin()->create();
    $lap = Lapangan::factory()->create(['harga_per_jam' => 50000, 'harga_member' => 45000]);

    // Dalam 30 hari dari Senin 2026-12-07 s.d. 2027-01-05: 7, 14, 21, 28 Des + 4 Jan = 5 Senin
    $jadwal = BookingTerjadwal::factory()->create([
        'lapangan_id' => $lap->id,
        'hari' => 'Senin',
        'jam_mulai' => '18:00:00',
        'jam_selesai' => '20:00:00',
        'tanggal_mulai_periode' => '2026-12-07',
        'tanggal_akhir_periode' => null,
        'status' => StatusAkun::Aktif,
    ]);

    $generator = app(RecurringBookingGenerator::class);
    $res1 = $generator->generate(30, [$jadwal->id], $admin);

    expect($res1->dibuat)->toBe(5);
    expect($res1->dilewati)->toBe(0);
    expect($res1->pesan)->toBe('Berhasil men-generate 5 slot booking baru untuk 30 hari ke depan. (Dilewati karena bentrok/tutup: 0)');

    $sample = Booking::query()->where('booking_terjadwal_id', $jadwal->id)->firstOrFail();
    expect($sample->sumber_booking)->toBe(SumberBooking::Terjadwal);
    expect((float) $sample->total_harga)->toBe(90000.0); // 2 jam * harga_member 45.000

    // Jalankan kedua kali -> 0 baru, 0 dilewati (idempoten)
    $res2 = $generator->generate(30, [$jadwal->id], $admin);
    expect($res2->dibuat)->toBe(0);
    expect($res2->dilewati)->toBe(0);

    expect(LogAktivitas::query()->where('aksi', 'Generate Jadwal Rutin')->where('kategori', LogKategori::Booking->value)->count())->toBe(2);
});

test('bentrok dengan booking pelanggan dan Maintenance dilewati serta dicatat di log (BR-22)', function () {
    $admin = User::factory()->admin()->create();
    $lap = Lapangan::factory()->maintenance('2026-12-14', '2026-12-14', 'Cat ulang')->create();
    $jadwal = BookingTerjadwal::factory()->create([
        'lapangan_id' => $lap->id,
        'hari' => 'Senin',
        'jam_mulai' => '18:00:00',
        'jam_selesai' => '19:00:00',
        'tanggal_mulai_periode' => '2026-12-07',
    ]);

    // Pelanggan pesan Senin 2026-12-21
    app(BookingService::class)->create(new NewBooking(
        lapanganId: $lap->id,
        tanggal: '2026-12-21',
        jamMulai: '18:00',
        jamSelesai: '19:00',
        nama: 'Pelanggan Umum',
        noHp: '081234567890',
        source: SumberBooking::LandingPage,
    ));

    // 2026-12-07 (OK), 2026-12-14 (Maintenance -> Skip Operasional), 2026-12-21 (Bentrok -> Peringatan Bentrok Rutin), 2026-12-28 (OK)
    $res = app(RecurringBookingGenerator::class)->generate(25, null, $admin);

    expect($res->dibuat)->toBe(2);
    expect($res->dilewati)->toBe(2);
    expect(LogAktivitas::query()->where('aksi', 'Skip Operasional')->count())->toBe(1);
    expect(LogAktivitas::query()->where('aksi', 'Peringatan Bentrok Rutin')->count())->toBe(1);
});

test('jadwal Nonaktif tidak diproses dan hapus jadwal tidak menghapus booking yang sudah ter-generate (BR-25)', function () {
    $admin = User::factory()->admin()->create();
    $lap = Lapangan::factory()->create();

    $aktif = BookingTerjadwal::factory()->create([
        'lapangan_id' => $lap->id,
        'hari' => 'Senin',
        'tanggal_mulai_periode' => '2026-12-07',
        'status' => StatusAkun::Aktif,
    ]);
    BookingTerjadwal::factory()->create([
        'lapangan_id' => $lap->id,
        'hari' => 'Senin',
        'tanggal_mulai_periode' => '2026-12-07',
        'status' => StatusAkun::Nonaktif,
    ]);

    $res = app(RecurringBookingGenerator::class)->generate(7, null, $admin);
    expect($res->dibuat)->toBe(1);

    $this->actingAs($admin)->delete("/admin/schedules/{$aktif->id}")->assertRedirect();
    expect(Booking::query()->count())->toBe(1);
    expect(Booking::query()->firstOrFail()->booking_terjadwal_id)->toBeNull();
});

test('Kasir dapat melihat jadwal tetapi mendapat 403 saat kelola atau generate, dan member pakai firstOrCreate (FR-SCH-02)', function () {
    $kasir = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $lap = Lapangan::factory()->create();

    $this->actingAs($kasir)->get('/admin/schedules')->assertStatus(200);
    $this->actingAs($kasir)->post('/admin/schedules/generate', ['days' => 7])->assertStatus(403);

    $this->actingAs($admin)->post('/admin/schedules', [
        'nama_member' => 'Komang Member',
        'no_hp' => '0812-3456-7890',
        'lapangan_id' => $lap->id,
        'hari' => 'Senin,Rabu',
        'jam_mulai' => '18:00',
        'jam_selesai' => '19:00',
        'tanggal_mulai_periode' => '2026-12-07',
    ])->assertRedirect('/admin/schedules');

    $this->actingAs($admin)->post('/admin/schedules', [
        'nama_member' => 'Komang Member',
        'no_hp' => '081234567890',
        'lapangan_id' => $lap->id,
        'hari' => 'Setiap Hari',
        'jam_mulai' => '19:00',
        'jam_selesai' => '20:00',
        'tanggal_mulai_periode' => '2026-12-07',
    ])->assertRedirect('/admin/schedules');

    expect(Member::query()->where('no_hp', '081234567890')->count())->toBe(1);
    expect(BookingTerjadwal::query()->count())->toBe(2);
});

<?php

use App\Enums\StatusBooking;
use App\Enums\StatusPembayaran;
use App\Enums\SumberBooking;
use App\Exceptions\InvalidTransitionException;
use App\Exceptions\SlotConflictException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Lapangan;
use App\Models\LogAktivitas;
use App\Services\BookingService;
use App\Services\DTO\NewBooking;
use App\Support\WaLink;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Makassar'));
});

afterEach(function () {
    Carbon::setTestNow();
});

test('booking berdampingan 18:00-19:00 dan 19:00-20:00 keduanya sukses (BR-03)', function () {
    $lap = Lapangan::factory()->create();

    $r1 = $this->postJson('/booking', [
        'lapangan_id' => $lap->id,
        'tanggal' => '2026-12-11',
        'jam_mulai' => '18:00',
        'jam_selesai' => '19:00',
        'nama_pemesan' => 'Pemain Satu',
        'no_hp' => '081234567890',
    ]);
    $r1->assertStatus(201);

    Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:20', 'Asia/Makassar'));

    $r2 = $this->postJson('/booking', [
        'lapangan_id' => $lap->id,
        'tanggal' => '2026-12-11',
        'jam_mulai' => '19:00',
        'jam_selesai' => '20:00',
        'nama_pemesan' => 'Pemain Dua',
        'no_hp' => '081234567891',
    ]);
    $r2->assertStatus(201);
});

test('booking beririsan sebagian ditolak dengan 409 (BR-04, BR-05)', function () {
    $lap = Lapangan::factory()->create();

    $this->postJson('/booking', [
        'lapangan_id' => $lap->id,
        'tanggal' => '2026-12-11',
        'jam_mulai' => '18:00',
        'jam_selesai' => '19:00',
        'nama_pemesan' => 'Pemain Satu',
        'no_hp' => '081234567890',
    ])->assertStatus(201);

    Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:20', 'Asia/Makassar'));

    $this->postJson('/booking', [
        'lapangan_id' => $lap->id,
        'tanggal' => '2026-12-11',
        'jam_mulai' => '18:30',
        'jam_selesai' => '19:30',
        'nama_pemesan' => 'Pemain Dua',
        'no_hp' => '081234567891',
    ])->assertStatus(409)
        ->assertJsonPath('message', 'Slot waktu pada lapangan yang Anda pilih sudah terisi. Silakan pilih jam atau lapangan lain.');
});

test('setelah cancel slot yang sama dapat dipesan lagi (BR-06)', function () {
    $lap = Lapangan::factory()->create();
    $service = app(BookingService::class);

    $booking = $service->create(new NewBooking(
        lapanganId: $lap->id,
        tanggal: '2026-12-11',
        jamMulai: '18:00',
        jamSelesai: '19:00',
        nama: 'Pemain Awal',
        noHp: '081234567890',
        source: SumberBooking::LandingPage,
    ));

    $service->cancel($booking);

    expect(BookingSlot::query()->where('booking_id', $booking->id)->count())->toBe(0);

    $this->postJson('/booking', [
        'lapangan_id' => $lap->id,
        'tanggal' => '2026-12-11',
        'jam_mulai' => '18:00',
        'jam_selesai' => '19:00',
        'nama_pemesan' => 'Pemain Baru',
        'no_hp' => '081234567899',
    ])->assertStatus(201);
});

test('manipulasi total_harga dan status dari klien publik diabaikan (BR-10, BR-11)', function () {
    $lap = Lapangan::factory()->create(['harga_per_jam' => 50000, 'harga_member' => 45000]);

    $resp = $this->postJson('/booking', [
        'lapangan_id' => $lap->id,
        'tanggal' => '2026-12-11',
        'jam_mulai' => '18:00',
        'jam_selesai' => '19:30',
        'nama_pemesan' => 'Hacker',
        'no_hp' => '081234567890',
        'total_harga' => 1,
        'status_booking' => 'Dikonfirmasi',
        'status_pembayaran' => 'Lunas',
        'nominal_dibayar' => 99999,
        'sumber_booking' => 'Admin',
    ]);

    $resp->assertStatus(201)
        ->assertJsonPath('total_harga', 75000)
        ->assertJsonPath('status_booking', 'Pending');

    $booking = Booking::query()->firstOrFail();
    expect((float) $booking->total_harga)->toBe(75000.0);
    expect($booking->status_booking)->toBe(StatusBooking::Pending);
    expect($booking->status_pembayaran)->toBe(StatusPembayaran::BelumBayar);
    expect((float) $booking->nominal_dibayar)->toBe(0.0);
    expect($booking->sumber_booking)->toBe(SumberBooking::LandingPage);
});

test('harga Terjadwal memakai harga_member dan tidak menulis log per baris (BR-10, BR-15)', function () {
    $lap = Lapangan::factory()->create(['harga_per_jam' => 50000, 'harga_member' => 45000]);
    $service = app(BookingService::class);

    $booking = $service->create(new NewBooking(
        lapanganId: $lap->id,
        tanggal: '2026-12-11',
        jamMulai: '18:00',
        jamSelesai: '20:00',
        nama: 'Member Rutin',
        noHp: '081234567890',
        source: SumberBooking::Terjadwal,
        dibuatOleh: 'Sistem Trigger',
    ));

    expect((float) $booking->total_harga)->toBe(90000.0);
    expect($booking->status_booking)->toBe(StatusBooking::Dikonfirmasi);
    expect(LogAktivitas::query()->where('aksi', 'Booking Baru')->count())->toBe(0);
});

test('lapangan Maintenance hanya ditolak pada rentang tanggal tutup dan Non-Aktif selalu ditolak (BR-07)', function () {
    $maint = Lapangan::factory()->maintenance('2026-12-12', '2026-12-14', 'Perbaikan')->create();
    $nonAktif = Lapangan::factory()->nonAktif()->create();

    $this->postJson('/booking', [
        'lapangan_id' => $nonAktif->id,
        'tanggal' => '2026-12-11',
        'jam_mulai' => '18:00',
        'jam_selesai' => '19:00',
        'nama_pemesan' => 'Pemain',
        'no_hp' => '081234567890',
    ])->assertStatus(422);

    $this->postJson('/booking', [
        'lapangan_id' => $maint->id,
        'tanggal' => '2026-12-13',
        'jam_mulai' => '18:00',
        'jam_selesai' => '19:00',
        'nama_pemesan' => 'Pemain',
        'no_hp' => '081234567890',
    ])->assertStatus(422);

    $this->postJson('/booking', [
        'lapangan_id' => $maint->id,
        'tanggal' => '2026-12-15',
        'jam_mulai' => '18:00',
        'jam_selesai' => '19:00',
        'nama_pemesan' => 'Pemain',
        'no_hp' => '081234567890',
    ])->assertStatus(201);
});

test('validasi jam operasional, kelipatan 30, tanggal/jam lampau, dan BOOKING_MAX_DAYS_AHEAD (BR-01, BR-02, BR-08)', function () {
    $lap = Lapangan::factory()->create();

    $cases = [
        ['tanggal' => '2026-12-11', 'jam_mulai' => '07:30', 'jam_selesai' => '08:30'],
        ['tanggal' => '2026-12-11', 'jam_mulai' => '21:30', 'jam_selesai' => '22:30'],
        ['tanggal' => '2026-12-11', 'jam_mulai' => '18:15', 'jam_selesai' => '19:00'],
        ['tanggal' => '2026-12-11', 'jam_mulai' => '19:00', 'jam_selesai' => '18:00'],
        ['tanggal' => '2026-12-09', 'jam_mulai' => '18:00', 'jam_selesai' => '19:00'],
        ['tanggal' => '2026-12-10', 'jam_mulai' => '09:30', 'jam_selesai' => '10:30'],
        ['tanggal' => '2027-04-01', 'jam_mulai' => '18:00', 'jam_selesai' => '19:00'],
    ];

    foreach ($cases as $idx => $c) {
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Makassar')->addMinutes($idx));
        $this->postJson('/booking', [
            'lapangan_id' => $lap->id,
            'tanggal' => $c['tanggal'],
            'jam_mulai' => $c['jam_mulai'],
            'jam_selesai' => $c['jam_selesai'],
            'nama_pemesan' => 'Pemain Uji',
            'no_hp' => '081234567890',
        ])->assertStatus(422);
    }
});

test('GET /api/jadwal tidak membocorkan PII, menyembunyikan Dibatalkan dan Non-Aktif, serta menandai tutup', function () {
    $aktif = Lapangan::factory()->create(['kode_lapangan' => 'LAP-001']);
    $maint = Lapangan::factory()->maintenance('2026-12-11', '2026-12-12')->create(['kode_lapangan' => 'LAP-002']);
    $nonAktif = Lapangan::factory()->nonAktif()->create(['kode_lapangan' => 'LAP-003']);

    $service = app(BookingService::class);
    $b1 = $service->create(new NewBooking(
        lapanganId: $aktif->id,
        tanggal: '2026-12-11',
        jamMulai: '18:00',
        jamSelesai: '19:00',
        nama: 'Rahasia Pelanggan',
        noHp: '081999888777',
        source: SumberBooking::LandingPage,
    ));

    $b2 = $service->create(new NewBooking(
        lapanganId: $aktif->id,
        tanggal: '2026-12-11',
        jamMulai: '20:00',
        jamSelesai: '21:00',
        nama: 'Batal',
        noHp: '081222333444',
        source: SumberBooking::LandingPage,
    ));
    $service->cancel($b2);

    $resp = $this->getJson('/api/jadwal?tanggal=2026-12-11');
    $resp->assertStatus(200)
        ->assertJsonCount(2, 'lapangan')
        ->assertJsonCount(1, 'booking')
        ->assertJsonPath('tutup', [$maint->id]);

    $raw = $resp->getContent();
    expect($raw)->not->toContain('Rahasia Pelanggan');
    expect($raw)->not->toContain('081999888777');
    expect($raw)->not->toContain($b1->kode_booking);
    expect($raw)->not->toContain($nonAktif->kode_lapangan);
});

test('jeda 15 detik per sesi dan throttle 5/menit/IP ditegakkan pada POST /booking (BR-35)', function () {
    $lap = Lapangan::factory()->create();

    $this->postJson('/booking', [
        'lapangan_id' => $lap->id,
        'tanggal' => '2026-12-11',
        'jam_mulai' => '08:00',
        'jam_selesai' => '09:00',
        'nama_pemesan' => 'Pemain 1',
        'no_hp' => '081234567890',
    ])->assertStatus(201);

    // Dalam < 15 detik ditolak 429 dengan Retry-After
    $this->postJson('/booking', [
        'lapangan_id' => $lap->id,
        'tanggal' => '2026-12-11',
        'jam_mulai' => '09:00',
        'jam_selesai' => '10:00',
        'nama_pemesan' => 'Pemain 2',
        'no_hp' => '081234567890',
    ])->assertStatus(429)->assertHeader('Retry-After');

    // Uji throttle 5/menit/IP (dari sesi berbeda agar tidak terhalang jeda 15 detik)
    Carbon::setTestNow(Carbon::parse('2026-12-10 10:05:00', 'Asia/Makassar'));
    config()->set('sorga.public_booking_cooldown_seconds', 0);

    for ($i = 1; $i <= 5; $i++) {
        $h1 = sprintf('%02d:00', 10 + $i);
        $h2 = sprintf('%02d:00', 11 + $i);
        $this->postJson('/booking', [
            'lapangan_id' => $lap->id,
            'tanggal' => '2026-12-11',
            'jam_mulai' => $h1,
            'jam_selesai' => $h2,
            'nama_pemesan' => "Pemain {$i}",
            'no_hp' => '081234567890',
        ])->assertStatus(201);
    }

    // Request ke-6 dalam jendela 1 menit -> 429 dari throttle IP
    $this->postJson('/booking', [
        'lapangan_id' => $lap->id,
        'tanggal' => '2026-12-11',
        'jam_mulai' => '17:00',
        'jam_selesai' => '18:00',
        'nama_pemesan' => 'Pemain 6',
        'no_hp' => '081234567890',
    ])->assertStatus(429);
});

test('update() menghitung ulang harga, menukar slot, dan menjaga slot lama saat bentrok (Lampiran B3)', function () {
    $lap = Lapangan::factory()->create(['harga_per_jam' => 50000]);
    $service = app(BookingService::class);

    $b1 = $service->create(new NewBooking(
        lapanganId: $lap->id,
        tanggal: '2026-12-11',
        jamMulai: '18:00',
        jamSelesai: '19:00',
        nama: 'B1',
        noHp: '081234567890',
        source: SumberBooking::Admin,
        dibuatOleh: 'Admin',
    ));

    $service->create(new NewBooking(
        lapanganId: $lap->id,
        tanggal: '2026-12-11',
        jamMulai: '20:00',
        jamSelesai: '21:00',
        nama: 'B2',
        noHp: '081234567891',
        source: SumberBooking::Admin,
        dibuatOleh: 'Admin',
    ));

    // Ubah b1 menjadi 18:00-19:30 -> harga jadi 75.000, slot jadi 3 baris
    $updated = $service->update($b1, [
        'jam_mulai' => '18:00',
        'jam_selesai' => '19:30',
    ]);
    expect((float) $updated->total_harga)->toBe(75000.0);
    expect(BookingSlot::query()->where('booking_id', $b1->id)->count())->toBe(3);

    // Ubah b1 ke 19:30-21:00 (bentrok dengan B2) -> gagal dan slot lama 3 baris tetap utuh
    expect(fn () => $service->update($b1, [
        'jam_mulai' => '19:30',
        'jam_selesai' => '21:00',
    ]))->toThrow(SlotConflictException::class);

    expect(BookingSlot::query()->where('booking_id', $b1->id)->count())->toBe(3);
});

test('transisi status ilegal ditolak dan WaLink terformat sesuai BR-30', function () {
    $lap = Lapangan::factory()->create(['nama_lapangan' => 'Lapangan 1', 'harga_per_jam' => 50000]);
    $service = app(BookingService::class);

    $b = $service->create(new NewBooking(
        lapanganId: $lap->id,
        tanggal: '2026-12-11',
        jamMulai: '18:00',
        jamSelesai: '19:00',
        nama: 'Wayan',
        noHp: '081234567890',
        source: SumberBooking::LandingPage,
    ));

    expect(fn () => $service->transition($b, StatusBooking::Selesai))
        ->toThrow(InvalidTransitionException::class);

    $wa = WaLink::build($b, 'Lapangan 1', '0812-3456-7890');
    expect($wa)->toStartWith('https://wa.me/6281234567890?text=');
    expect(urldecode($wa))->toContain($b->kode_booking)
        ->toContain('Lapangan 1')
        ->toContain('Rp 50.000');

    // Query integritas ERD §6 harus 0 baris
    $broken = DB::select("
        SELECT b.id
        FROM booking b
        LEFT JOIN booking_slot s ON s.booking_id = b.id
        WHERE b.status_booking <> 'Dibatalkan'
        GROUP BY b.id, b.jam_mulai, b.jam_selesai
        HAVING COUNT(s.id) <> TIMESTAMPDIFF(MINUTE, b.jam_mulai, b.jam_selesai) / 30
    ");
    expect($broken)->toHaveCount(0);
});

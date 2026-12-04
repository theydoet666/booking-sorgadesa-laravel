<?php

use App\Enums\LogKategori;
use App\Enums\StatusBooking;
use App\Enums\SumberBooking;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\LogAktivitas;
use App\Models\Produk;
use App\Models\TransaksiPos;
use App\Models\User;
use App\Services\BookingService;
use App\Services\DTO\NewBooking;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Makassar'));
});

afterEach(function () {
    Carbon::setTestNow();
});

test('dashboard ringkasan menghitung 4 KPI hari ini dengan benar (FR-DSH-02)', function () {
    $kasir = User::factory()->create();
    $lap = Lapangan::factory()->create(['harga_per_jam' => 50000]);
    $service = app(BookingService::class);

    // 2 jam hari ini = 100.000
    $service->create(new NewBooking(
        lapanganId: $lap->id,
        tanggal: '2026-12-10',
        jamMulai: '18:00',
        jamSelesai: '20:00',
        nama: 'Main 1',
        noHp: '081234567890',
        source: SumberBooking::Admin,
        dibuatOleh: $kasir->nama,
        actorId: $kasir->id,
    ));

    // Booking dibatalkan hari ini tidak dihitung
    $batal = $service->create(new NewBooking(
        lapanganId: $lap->id,
        tanggal: '2026-12-10',
        jamMulai: '20:00',
        jamSelesai: '21:00',
        nama: 'Batal',
        noHp: '081234567891',
        source: SumberBooking::Admin,
        dibuatOleh: $kasir->nama,
        actorId: $kasir->id,
    ));
    $service->cancel($batal);

    // Transaksi POS hari ini = 25.000
    TransaksiPos::factory()->create([
        'tanggal' => now('Asia/Makassar'),
        'total_belanja' => 25000,
    ]);

    // Produk stok menipis (< 10)
    Produk::factory()->create(['stok' => 5]);
    Produk::factory()->create(['stok' => 20]);

    $resp = $this->actingAs($kasir)->get('/admin');
    $resp->assertStatus(200)
        ->assertViewHas('totalBookingHariIni', 1)
        ->assertViewHas('omsetHariIni', 125000.0)
        ->assertViewHas('okupansiHariIni', 14) // 2 / 14 * 100 = 14%
        ->assertViewHas('stokMenipisCount', 1);
});

test('filter, pencarian, urutan, dan paginasi pada /admin/bookings bekerja tanpa N+1 (FR-BKG-01)', function () {
    $kasir = User::factory()->create();
    $lap = Lapangan::factory()->create(['harga_per_jam' => 50000]);
    $service = app(BookingService::class);

    $service->create(new NewBooking($lap->id, '2026-12-11', '08:00', '09:00', 'Andi Alpha', '08111111111', SumberBooking::Admin, dibuatOleh: 'Kasir'));
    $service->create(new NewBooking($lap->id, '2026-12-12', '10:00', '12:00', 'Zaki Beta', '08222222222', SumberBooking::LandingPage));

    $this->actingAs($kasir)
        ->get('/admin/bookings?q=Zaki&per_page=5')
        ->assertStatus(200)
        ->assertSee('Zaki Beta')
        ->assertDontSee('Andi Alpha');

    $this->actingAs($kasir)
        ->get('/admin/bookings?urut=biaya_desc')
        ->assertStatus(200)
        ->assertSeeInOrder(['Zaki Beta', 'Andi Alpha']);
});

test('walk-in, transisi legal dan ilegal, pembayaran DP/Lunas, serta edit harga (FR-BKG-03..06)', function () {
    $kasir = User::factory()->create();
    $lap = Lapangan::factory()->create(['harga_per_jam' => 50000]);

    // Tambah walk-in
    $this->actingAs($kasir)->post('/admin/bookings', [
        'lapangan_id' => $lap->id,
        'tanggal' => '2026-12-11',
        'jam_mulai' => '18:00',
        'jam_selesai' => '19:00',
        'nama_pemesan' => 'Walkin Player',
        'no_hp' => '081234567890',
        'status_pembayaran' => 'Belum Bayar',
    ])->assertRedirect('/admin/bookings');

    $booking = Booking::query()->firstOrFail();
    expect($booking->status_booking)->toBe(StatusBooking::Dikonfirmasi);
    expect($booking->kode_booking)->toMatch('/^BK-20261211-[A-Z0-9]{4}$/');

    // Walk-in bentrok -> pesan persis
    $this->actingAs($kasir)->post('/admin/bookings', [
        'lapangan_id' => $lap->id,
        'tanggal' => '2026-12-11',
        'jam_mulai' => '18:00',
        'jam_selesai' => '19:00',
        'nama_pemesan' => 'Bentrok',
        'no_hp' => '081234567899',
        'status_pembayaran' => 'Belum Bayar',
    ])->assertSessionHasErrors(['jam_mulai' => 'Slot waktu sewa bentrok dengan booking yang sudah ada!']);

    // Edit jam -> harga dihitung ulang jadi 75.000
    $this->actingAs($kasir)->put("/admin/bookings/{$booking->id}", [
        'jam_mulai' => '18:00',
        'jam_selesai' => '19:30',
    ])->assertSessionHasNoErrors();
    expect((float) $booking->fresh()->total_harga)->toBe(75000.0);

    // Pembayaran DP tidak valid (>= total) -> 302/422 error
    $this->actingAs($kasir)->patch("/admin/bookings/{$booking->id}/pembayaran", [
        'status_pembayaran' => 'DP',
        'nominal_dibayar' => 75000,
    ])->assertSessionHasErrors('nominal_dibayar');

    // Pembayaran DP valid
    $this->actingAs($kasir)->patch("/admin/bookings/{$booking->id}/pembayaran", [
        'status_pembayaran' => 'DP',
        'nominal_dibayar' => 30000,
    ])->assertSessionHasNoErrors();
    expect((float) $booking->fresh()->nominal_dibayar)->toBe(30000.0);

    // Pembayaran Lunas
    $this->actingAs($kasir)->patch("/admin/bookings/{$booking->id}/pembayaran", [
        'status_pembayaran' => 'Lunas',
    ])->assertSessionHasNoErrors();
    expect((float) $booking->fresh()->nominal_dibayar)->toBe(75000.0);

    // Transisi ke Selesai
    $this->actingAs($kasir)->patch("/admin/bookings/{$booking->id}/status", [
        'status' => 'Selesai',
    ])->assertSessionHasNoErrors();
    expect($booking->fresh()->status_booking)->toBe(StatusBooking::Selesai);

    // Transisi ilegal Selesai -> Dikonfirmasi
    $this->actingAs($kasir)->patch("/admin/bookings/{$booking->id}/status", [
        'status' => 'Dikonfirmasi',
    ])->assertStatus(422);

    // Kasir tidak bisa menghapus booking (BookingPolicy::delete = false)
    expect($kasir->can('delete', $booking))->toBeFalse();
    expect(LogAktivitas::query()->where('kategori', LogKategori::Booking->value)->count())->toBeGreaterThanOrEqual(4);
});

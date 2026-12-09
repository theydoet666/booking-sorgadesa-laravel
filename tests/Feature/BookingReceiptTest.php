<?php

use App\Enums\MetodeBayar;
use App\Enums\StatusBooking;
use App\Enums\StatusPembayaran;
use App\Models\Booking;
use App\Models\BookingPembayaran;
use App\Models\Lapangan;
use App\Models\User;
use App\Support\BookingQr;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

test('mencatat pembayaran booking membuat baris ledger dan status pembayaran otomatis', function () {
    $kasir = User::factory()->create(['nama' => 'Kasir Dua']);
    $booking = Booking::factory()->create([
        'status_booking' => StatusBooking::Dikonfirmasi,
        'status_pembayaran' => StatusPembayaran::BelumBayar,
        'nominal_dibayar' => 0,
        'total_harga' => 100000,
    ]);

    $this->actingAs($kasir)->post("/admin/bookings/{$booking->id}/pembayaran/catat", [
        'nominal' => 40000,
        'metode_bayar' => 'QRIS',
        'catatan' => 'DP',
        'aksi' => 'simpan',
    ])->assertRedirect();

    $booking->refresh();
    expect((float) $booking->nominal_dibayar)->toBe(40000.0);
    expect($booking->status_pembayaran)->toBe(StatusPembayaran::DP);
    expect($booking->sisaTagihan())->toBe(60000.0);

    $pembayaran = BookingPembayaran::query()->firstOrFail();
    expect((float) $pembayaran->nominal)->toBe(40000.0);
    expect($pembayaran->metode_bayar)->toBe(MetodeBayar::QRIS);
    expect($pembayaran->petugas_nama)->toBe('Kasir Dua');

    $this->actingAs($kasir)->post("/admin/bookings/{$booking->id}/pembayaran/catat", [
        'nominal' => 60000,
        'metode_bayar' => 'Tunai',
        'aksi' => 'simpan',
    ])->assertRedirect();

    $booking->refresh();
    expect($booking->status_pembayaran)->toBe(StatusPembayaran::Lunas);
    expect((float) $booking->nominal_dibayar)->toBe(100000.0);
    expect(BookingPembayaran::query()->count())->toBe(2);
});

test('pembayaran melebihi sisa dan pembayaran booking dibatalkan ditolak', function () {
    $kasir = User::factory()->create();
    $booking = Booking::factory()->create([
        'status_booking' => StatusBooking::Dikonfirmasi,
        'nominal_dibayar' => 0,
        'total_harga' => 50000,
    ]);

    $this->actingAs($kasir)->post("/admin/bookings/{$booking->id}/pembayaran/catat", [
        'nominal' => 60000,
        'metode_bayar' => 'Tunai',
        'aksi' => 'simpan',
    ])->assertSessionHasErrors('nominal');

    expect(BookingPembayaran::query()->count())->toBe(0);
    expect((float) $booking->fresh()->nominal_dibayar)->toBe(0.0);

    $batal = Booking::factory()->create([
        'status_booking' => StatusBooking::Dibatalkan,
        'nominal_dibayar' => 0,
        'total_harga' => 50000,
    ]);

    $this->actingAs($kasir)->post("/admin/bookings/{$batal->id}/pembayaran/catat", [
        'nominal' => 10000,
        'metode_bayar' => 'Tunai',
        'aksi' => 'simpan',
    ])->assertSessionHasErrors('nominal');
});

test('struk bukti booking dapat dicetak staf dan memuat rincian', function () {
    $kasir = User::factory()->create();
    $lap = Lapangan::factory()->create(['nama_lapangan' => 'Lapangan Utama']);
    $booking = Booking::factory()->create([
        'lapangan_id' => $lap->id,
        'nama_pemesan' => 'Made Sutrisna',
        'status_booking' => StatusBooking::Dikonfirmasi,
        'status_pembayaran' => StatusPembayaran::DP,
        'nominal_dibayar' => 40000,
        'total_harga' => 100000,
        'catatan' => 'Bawa bola sendiri',
    ]);

    BookingPembayaran::query()->create([
        'booking_id' => $booking->id,
        'tanggal' => now('Asia/Makassar'),
        'nominal' => 40000,
        'metode_bayar' => MetodeBayar::QRIS,
        'catatan' => 'DP',
        'user_id' => $kasir->id,
        'petugas_nama' => $kasir->nama,
    ]);

    $this->get("/admin/bookings/{$booking->id}/struk")->assertRedirect('/login');

    $this->actingAs($kasir)->get("/admin/bookings/{$booking->id}/struk")
        ->assertOk()
        ->assertSee('Bukti Booking Lapangan')
        ->assertSee('Made Sutrisna')
        ->assertSee('Lapangan Utama')
        ->assertSee('Rp 100.000')
        ->assertSee('Rp 40.000')
        ->assertSee('Rp 60.000')
        ->assertSee('Bawa bola sendiri')
        ->assertSee('DP');
});

test('kuitansi pembayaran dapat dicetak dan menampilkan sisa tagihan', function () {
    $kasir = User::factory()->create();
    $lap = Lapangan::factory()->create(['nama_lapangan' => 'Lapangan Dua']);
    $booking = Booking::factory()->create([
        'lapangan_id' => $lap->id,
        'nama_pemesan' => 'Ni Luh Ayu',
        'status_booking' => StatusBooking::Dikonfirmasi,
        'status_pembayaran' => StatusPembayaran::DP,
        'nominal_dibayar' => 30000,
        'total_harga' => 50000,
    ]);

    $pembayaran = BookingPembayaran::query()->create([
        'booking_id' => $booking->id,
        'tanggal' => now('Asia/Makassar'),
        'nominal' => 30000,
        'metode_bayar' => MetodeBayar::Tunai,
        'catatan' => 'DP',
        'user_id' => $kasir->id,
        'petugas_nama' => $kasir->nama,
    ]);

    $this->get("/admin/bookings/pembayaran/{$pembayaran->id}/struk")->assertRedirect('/login');

    $this->actingAs($kasir)->get("/admin/bookings/pembayaran/{$pembayaran->id}/struk")
        ->assertOk()
        ->assertSee('Kuitansi Pembayaran')
        ->assertSee('KWT-01')
        ->assertSee('Ni Luh Ayu')
        ->assertSee('Rp 30.000')
        ->assertSee('Rp 20.000');
});

test('struk publik hanya dapat diakses lewat signed URL', function () {
    $booking = Booking::factory()->create(['status_booking' => StatusBooking::Dikonfirmasi]);

    $pembayaran = BookingPembayaran::query()->create([
        'booking_id' => $booking->id,
        'tanggal' => now('Asia/Makassar'),
        'nominal' => 25000,
        'metode_bayar' => MetodeBayar::Tunai,
        'petugas_nama' => 'Sistem',
    ]);

    $strukBooking = URL::temporarySignedRoute('booking.struk', now()->addDays(7), ['booking' => $booking->id]);
    $strukPembayaran = URL::temporarySignedRoute('booking.pembayaran.struk', now()->addDays(7), ['pembayaran' => $pembayaran->id]);

    $this->get($strukBooking)->assertOk()
        ->assertSee('Bukti Booking Lapangan')
        ->assertSee('data-proof-card', false)
        ->assertSee('data-proof-qr', false)
        ->assertSee('Scan saat datang')
        ->assertSee('Simpan PNG');
    $this->get($strukPembayaran)->assertOk()->assertSee('Kuitansi Pembayaran');

    $this->get("/struk-booking/{$booking->id}")->assertStatus(403);
    $this->get("/struk-pembayaran/{$pembayaran->id}")->assertStatus(403);
});

test('response booking publik menyertakan struk_url bertanda tangan yang bisa dibuka', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Makassar'));

    try {
        $lap = Lapangan::factory()->create();

        $resp = $this->postJson('/booking', [
            'lapangan_id' => $lap->id,
            'tanggal' => '2026-12-11',
            'jam_mulai' => '18:00',
            'jam_selesai' => '19:00',
            'nama_pemesan' => 'Pemain Publik',
            'no_hp' => '081234567890',
        ])->assertStatus(201);

        $url = $resp->json('struk_url');
        expect($url)->toBeString();

        $this->get($url)->assertOk()
            ->assertSee('Bukti Booking Lapangan')
            ->assertSee('Pemain Publik')
            ->assertSee('data-proof-card', false)
            ->assertSee('data-proof-qr', false);
    } finally {
        Carbon::setTestNow();
    }
});

test('qr identitas booking dihasilkan sebagai svg inline tanpa deklarasi xml', function () {
    $svg = BookingQr::svg('BK-20261209-ABCD1234', 240, 1);

    expect($svg)->toStartWith('<svg')
        ->not->toContain('<?xml')
        ->toContain('viewBox')
        ->toContain('<path');
});

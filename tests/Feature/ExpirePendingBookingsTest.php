<?php

use App\Enums\LogKategori;
use App\Enums\StatusBooking;
use App\Enums\StatusPembayaran;
use App\Enums\SumberBooking;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Lapangan;
use App\Models\LogAktivitas;
use App\Services\BookingService;
use App\Services\DTO\NewBooking;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('bookings:expire-pending hanya membatalkan Pending Belum Bayar Landing Page yang lewat 2 jam atau tanggal lampau (BR-26)', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-10 12:00:00', 'Asia/Makassar'));

    $lap = Lapangan::factory()->create();
    $service = app(BookingService::class);

    // 1. Expired karena umur 2 jam 1 menit
    $expiredOld = $service->create(new NewBooking($lap->id, '2026-12-11', '08:00', '09:00', 'Exp Old', '08111111111', SumberBooking::LandingPage));
    Booking::query()->where('id', $expiredOld->id)->update(['created_at' => Carbon::parse('2026-12-10 09:59:00', 'Asia/Makassar')]);

    // 2. Belum expired (umur 1 jam 59 menit)
    $stillFresh = $service->create(new NewBooking($lap->id, '2026-12-11', '09:00', '10:00', 'Fresh', '08111111112', SumberBooking::LandingPage));
    Booking::query()->where('id', $stillFresh->id)->update(['created_at' => Carbon::parse('2026-12-10 10:01:00', 'Asia/Makassar')]);

    // 3. Expired karena tanggal main kemarin (meski umur < 2 jam)
    $expiredPastDate = Booking::factory()->create([
        'lapangan_id' => $lap->id,
        'tanggal' => '2026-12-09',
        'jam_mulai' => '18:00:00',
        'jam_selesai' => '19:00:00',
        'sumber_booking' => SumberBooking::LandingPage,
        'status_booking' => StatusBooking::Pending,
        'status_pembayaran' => StatusPembayaran::BelumBayar,
        'created_at' => Carbon::parse('2026-12-10 11:30:00', 'Asia/Makassar'),
    ]);
    BookingSlot::query()->create(['booking_id' => $expiredPastDate->id, 'lapangan_id' => $lap->id, 'tanggal' => '2026-12-09', 'jam_slot' => '18:00:00']);

    // 4. Tidak boleh disentuh: DP, Dikonfirmasi, Admin
    $dpBooking = $service->create(new NewBooking($lap->id, '2026-12-11', '10:00', '11:00', 'DP User', '08111111113', SumberBooking::LandingPage));
    $service->updatePayment($dpBooking, StatusPembayaran::DP, 20000);
    Booking::query()->where('id', $dpBooking->id)->update(['created_at' => Carbon::parse('2026-12-10 08:00:00', 'Asia/Makassar')]);

    $adminPending = Booking::factory()->create([
        'lapangan_id' => $lap->id,
        'tanggal' => '2026-12-11',
        'jam_mulai' => '11:00:00',
        'jam_selesai' => '12:00:00',
        'sumber_booking' => SumberBooking::Admin,
        'status_booking' => StatusBooking::Pending,
        'status_pembayaran' => StatusPembayaran::BelumBayar,
        'created_at' => Carbon::parse('2026-12-10 08:00:00', 'Asia/Makassar'),
    ]);

    $this->artisan('bookings:expire-pending')->assertExitCode(0);

    expect($expiredOld->fresh()->status_booking)->toBe(StatusBooking::Dibatalkan);
    expect($expiredOld->fresh()->catatan)->toContain('[Otomatis Dibatalkan: Batas Waktu Pembayaran Habis]');
    expect(BookingSlot::query()->where('booking_id', $expiredOld->id)->count())->toBe(0);

    expect($expiredPastDate->fresh()->status_booking)->toBe(StatusBooking::Dibatalkan);
    expect(BookingSlot::query()->where('booking_id', $expiredPastDate->id)->count())->toBe(0);

    expect($stillFresh->fresh()->status_booking)->toBe(StatusBooking::Pending);
    expect($dpBooking->fresh()->status_booking)->toBe(StatusBooking::Pending);
    expect($adminPending->fresh()->status_booking)->toBe(StatusBooking::Pending);

    expect(LogAktivitas::query()->where('aksi', 'Pembersihan Booking Expired')->where('kategori', LogKategori::System->value)->count())->toBe(1);

    // Idempoten: jalankan kedua kali tidak menulis log baru
    $this->artisan('bookings:expire-pending')->assertExitCode(0);
    expect(LogAktivitas::query()->where('aksi', 'Pembersihan Booking Expired')->count())->toBe(1);

    Carbon::setTestNow();
});

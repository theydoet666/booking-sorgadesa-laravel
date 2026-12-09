<?php

use App\Enums\StatusBooking;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('halaman scan booking hanya dapat diakses staf yang sudah login', function () {
    $this->get('/admin/bookings/scan')->assertRedirect('/login');

    $kasir = User::factory()->create();

    $this->actingAs($kasir)
        ->get('/admin/bookings/scan')
        ->assertOk()
        ->assertSee('Scanner QR', false)
        ->assertSee('bookingScan', false);
});

test('lookup kode booking mengembalikan data booking untuk kode yang valid', function () {
    $kasir = User::factory()->create();
    $lap = Lapangan::factory()->create(['nama_lapangan' => 'Lapangan Utara']);
    $booking = Booking::factory()->create([
        'kode_booking' => 'BK-20261209-ABCD1234',
        'lapangan_id' => $lap->id,
        'nama_pemesan' => 'Pemain Scan',
        'status_booking' => StatusBooking::Pending,
    ]);

    $resp = $this->actingAs($kasir)
        ->getJson('/admin/bookings/scan/lookup?code='.strtolower($booking->kode_booking))
        ->assertOk()
        ->assertJson([
            'found' => true,
            'booking' => [
                'kode_booking' => 'BK-20261209-ABCD1234',
                'nama_pemesan' => 'Pemain Scan',
                'lapangan' => 'Lapangan Utara',
                'status_booking' => 'Pending',
            ],
        ]);

    expect($resp->json('booking.urls.status'))->toContain('/admin/bookings/'.$booking->id.'/status');
    expect($resp->json('booking.urls.struk'))->toContain('/admin/bookings/'.$booking->id.'/struk');
});

test('lookup kode booking tidak membocorkan data untuk kode yang tidak dikenal', function () {
    $kasir = User::factory()->create();

    $this->actingAs($kasir)
        ->getJson('/admin/bookings/scan/lookup?code=BK-99999999-ZZZZ9999')
        ->assertOk()
        ->assertJson(['found' => false]);
});

test('lookup kode kosong ditolak dengan found false', function () {
    $kasir = User::factory()->create();

    $this->actingAs($kasir)
        ->getJson('/admin/bookings/scan/lookup')
        ->assertOk()
        ->assertJson(['found' => false]);
});

<?php

use App\Models\Lapangan;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('booking publik mengirim notifikasi WA ke nomor_wa_admin via Fonnte saat diaktifkan', function () {
    Http::fake([
        'https://api.fonnte.com/send' => Http::response(['status' => true, 'detail' => 'success'], 200),
    ]);

    config([
        'services.fonnte.enabled' => true,
        'services.fonnte.token' => 'token-uji-fonnte',
        'services.fonnte.target' => '',
        'services.fonnte.endpoint' => 'https://api.fonnte.com/send',
    ]);

    app(SettingService::class)->saveMany([
        'nomor_wa_admin' => '6281234567899',
    ]);

    $lapangan = Lapangan::factory()->create([
        'kode_lapangan' => 'LAP-WA1',
        'nama_lapangan' => 'Lapangan Utama',
        'harga_per_jam' => 50000,
    ]);

    $tanggal = Carbon::tomorrow('Asia/Makassar')->format('Y-m-d');

    $resp = $this->postJson('/booking', [
        'lapangan_id' => $lapangan->id,
        'tanggal' => $tanggal,
        'jam_mulai' => '09:00',
        'jam_selesai' => '11:00',
        'nama_pemesan' => 'Wayan Sudira',
        'no_hp' => '081298765432',
        'catatan' => 'Bawa raket sendiri',
    ]);

    $resp->assertStatus(201);
    $kode = $resp->json('kode_booking');

    Http::assertSent(function (Request $request) use ($kode) {
        $data = $request->data();

        return $request->url() === 'https://api.fonnte.com/send'
            && $request->hasHeader('Authorization', 'token-uji-fonnte')
            && ($data['target'] ?? '') === '6281234567899'
            && ($data['countryCode'] ?? '') === '62'
            && str_contains((string) ($data['message'] ?? ''), (string) $kode)
            && str_contains((string) ($data['message'] ?? ''), 'Wayan Sudira')
            && str_contains((string) ($data['message'] ?? ''), 'Lapangan Utama');
    });
});

test('booking publik menggunakan FONNTE_TARGET jika disetel khusus', function () {
    Http::fake([
        'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
    ]);

    config([
        'services.fonnte.enabled' => true,
        'services.fonnte.token' => 'token-uji-fonnte',
        'services.fonnte.target' => '120363000000000000@g.us',
    ]);

    $lapangan = Lapangan::factory()->create(['kode_lapangan' => 'LAP-WA2']);
    $tanggal = Carbon::tomorrow('Asia/Makassar')->format('Y-m-d');

    $this->postJson('/booking', [
        'lapangan_id' => $lapangan->id,
        'tanggal' => $tanggal,
        'jam_mulai' => '10:00',
        'jam_selesai' => '11:00',
        'nama_pemesan' => 'Made Grup',
        'no_hp' => '081111222333',
    ])->assertStatus(201);

    Http::assertSent(fn (Request $request): bool => ($request->data()['target'] ?? '') === '120363000000000000@g.us');
});

test('notifikasi Fonnte tidak dikirim jika dinonaktifkan atau token kosong', function () {
    Http::fake();

    config([
        'services.fonnte.enabled' => false,
        'services.fonnte.token' => '',
    ]);

    $lapangan = Lapangan::factory()->create(['kode_lapangan' => 'LAP-WA3']);
    $tanggal = Carbon::tomorrow('Asia/Makassar')->format('Y-m-d');

    $this->postJson('/booking', [
        'lapangan_id' => $lapangan->id,
        'tanggal' => $tanggal,
        'jam_mulai' => '12:00',
        'jam_selesai' => '13:00',
        'nama_pemesan' => 'Ketut Off',
        'no_hp' => '081234567890',
    ])->assertStatus(201);

    Http::assertNothingSent();
});

test('kegagalan API Fonnte tidak menggagalkan booking publik', function () {
    Http::fake([
        'https://api.fonnte.com/send' => Http::response(['status' => false, 'reason' => 'disconnected'], 500),
    ]);

    config([
        'services.fonnte.enabled' => true,
        'services.fonnte.token' => 'token-uji-fonnte',
        'services.fonnte.target' => '6281234567890',
    ]);

    $lapangan = Lapangan::factory()->create(['kode_lapangan' => 'LAP-WA4']);
    $tanggal = Carbon::tomorrow('Asia/Makassar')->format('Y-m-d');

    $this->postJson('/booking', [
        'lapangan_id' => $lapangan->id,
        'tanggal' => $tanggal,
        'jam_mulai' => '14:00',
        'jam_selesai' => '15:00',
        'nama_pemesan' => 'Nyoman Resilient',
        'no_hp' => '081234567891',
    ])->assertStatus(201);
});

<?php

use App\Models\Booking;
use App\Models\TransaksiPos;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('ekspor CSV menetralkan formula pada nama pemesan dan konsumen', function () {
    $admin = User::factory()->admin()->create();
    $today = now('Asia/Makassar')->toDateString();

    Booking::factory()->create([
        'nama_pemesan' => '=1+1',
        'tanggal' => $today,
    ]);

    TransaksiPos::factory()->create([
        'nama_konsumen' => '@SUM(1,1)',
        'tanggal' => now('Asia/Makassar'),
    ]);

    $response = $this->actingAs($admin)
        ->get("/admin/reports/csv?mulai={$today}&akhir={$today}");

    $response->assertOk();

    $csv = $response->streamedContent();

    expect($csv)->toContain("'=1+1")
        ->toContain("'@SUM(1,1)")
        ->not->toContain(',=1+1');
});

test('ekspor CSV mempertahankan nama normal', function () {
    $admin = User::factory()->admin()->create();
    $today = now('Asia/Makassar')->toDateString();

    Booking::factory()->create([
        'nama_pemesan' => 'Budi Santoso',
        'tanggal' => $today,
    ]);

    $response = $this->actingAs($admin)
        ->get("/admin/reports/csv?mulai={$today}&akhir={$today}");

    $response->assertOk();

    expect($response->streamedContent())->toContain('Budi Santoso');
});

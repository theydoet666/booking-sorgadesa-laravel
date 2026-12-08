<?php

use App\Models\BookingTerjadwal;
use App\Models\Lapangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('hapus lapangan yang memiliki jadwal rutin ditolak dan data tetap ada', function () {
    $admin = User::factory()->admin()->create();
    $lapangan = Lapangan::factory()->create(['nama_lapangan' => 'Lapangan Rutin']);
    $jadwal = BookingTerjadwal::factory()->create(['lapangan_id' => $lapangan->id]);

    $this->actingAs($admin)
        ->delete("/admin/settings/lapangan/{$lapangan->id}")
        ->assertSessionHasErrors('lapangan');

    $this->assertDatabaseHas('lapangan', ['id' => $lapangan->id]);
    $this->assertDatabaseHas('booking_terjadwal', ['id' => $jadwal->id]);
});

test('hapus lapangan tanpa booking dan jadwal berhasil', function () {
    $admin = User::factory()->admin()->create();
    $lapangan = Lapangan::factory()->create();

    $this->actingAs($admin)
        ->delete("/admin/settings/lapangan/{$lapangan->id}")
        ->assertRedirect(route('admin.settings.index', ['tab' => 'lapangan']));

    $this->assertDatabaseMissing('lapangan', ['id' => $lapangan->id]);
});

<?php

namespace Database\Factories;

use App\Enums\StatusLapangan;
use App\Models\Lapangan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lapangan>
 */
class LapanganFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $num = $this->faker->unique()->numberBetween(10, 999);

        return [
            'kode_lapangan' => 'LAP-'.$num,
            'nama_lapangan' => 'Lapangan '.$num,
            'status' => StatusLapangan::Aktif,
            'harga_per_jam' => 50000,
            'harga_member' => 45000,
            'keterangan' => 'Lantai karpet vinyl standar turnamen',
            'tanggal_tutup_mulai' => null,
            'tanggal_tutup_selesai' => null,
            'alasan_tutup' => null,
        ];
    }

    public function maintenance(?string $mulai = null, ?string $selesai = null, string $alasan = 'Perbaikan'): static
    {
        return $this->state(fn (): array => [
            'status' => StatusLapangan::Maintenance,
            'tanggal_tutup_mulai' => $mulai,
            'tanggal_tutup_selesai' => $selesai,
            'alasan_tutup' => $alasan,
        ]);
    }

    public function nonAktif(): static
    {
        return $this->state(fn (): array => [
            'status' => StatusLapangan::NonAktif,
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\StatusAkun;
use App\Models\BookingTerjadwal;
use App\Models\Lapangan;
use App\Models\Member;
use App\Support\KodeGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingTerjadwal>
 */
class BookingTerjadwalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_jadwal' => KodeGenerator::jadwal(),
            'member_id' => Member::factory(),
            'lapangan_id' => Lapangan::factory(),
            'hari' => 'Senin',
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '20:00:00',
            'tanggal_mulai_periode' => now()->toDateString(),
            'tanggal_akhir_periode' => null,
            'status' => StatusAkun::Aktif,
            'catatan' => null,
        ];
    }
}

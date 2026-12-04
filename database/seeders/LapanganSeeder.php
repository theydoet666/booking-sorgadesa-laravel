<?php

namespace Database\Seeders;

use App\Enums\StatusLapangan;
use App\Models\Lapangan;
use Illuminate\Database\Seeder;

class LapanganSeeder extends Seeder
{
    public function run(): void
    {
        $courts = [
            [
                'kode_lapangan' => 'LAP-001',
                'nama_lapangan' => 'Lapangan 1',
                'status' => StatusLapangan::Aktif,
                'harga_per_jam' => 50000,
                'harga_member' => 45000,
                'keterangan' => 'Karpet vinyl standar turnamen, pencahayaan LED anti-silau',
            ],
            [
                'kode_lapangan' => 'LAP-002',
                'nama_lapangan' => 'Lapangan 2',
                'status' => StatusLapangan::Aktif,
                'harga_per_jam' => 50000,
                'harga_member' => 45000,
                'keterangan' => 'Karpet vinyl standar turnamen, sirkulasi udara optimal',
            ],
            [
                'kode_lapangan' => 'LAP-003',
                'nama_lapangan' => 'Lapangan 3',
                'status' => StatusLapangan::Aktif,
                'harga_per_jam' => 50000,
                'harga_member' => 45000,
                'keterangan' => 'Karpet vinyl standar turnamen, dekat area tunggu',
            ],
            [
                'kode_lapangan' => 'LAP-004',
                'nama_lapangan' => 'Lapangan 4',
                'status' => StatusLapangan::Maintenance,
                'harga_per_jam' => 50000,
                'harga_member' => 45000,
                'keterangan' => 'Lapangan sisi timur',
                'alasan_tutup' => 'Perbaikan lampu LED',
            ],
        ];

        foreach ($courts as $court) {
            Lapangan::query()->updateOrCreate(
                ['kode_lapangan' => $court['kode_lapangan']],
                $court
            );
        }
    }
}

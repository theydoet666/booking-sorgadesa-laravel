<?php

namespace App\Services\DTO;

final readonly class ReportSummary
{
    /**
     * @param  array<int, array{id: int, kode_lapangan: string, nama_lapangan: string, status: string, total_booking: int, total_jam: float, omset: float, okupansi: int}>  $kinerjaLapangan
     * @param  array<int, array{kategori: string, qty: int, omset: float, laba: float}>  $rekapKategoriPos
     */
    public function __construct(
        public string $mulai,
        public string $akhir,
        public int $totalHari,
        public float $jamOperasionalPerHari,
        public float $omsetSewa,
        public float $omsetPos,
        public float $totalOmset,
        public float $labaKotorPos,
        public float $totalJamTerpakai,
        public int $okupansiKeseluruhan,
        public float $totalTerbayar,
        public float $totalPiutang,
        public array $kinerjaLapangan,
        public array $rekapKategoriPos,
    ) {}
}

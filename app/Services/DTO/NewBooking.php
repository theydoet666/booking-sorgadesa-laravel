<?php

namespace App\Services\DTO;

use App\Enums\StatusPembayaran;
use App\Enums\SumberBooking;

final readonly class NewBooking
{
    public function __construct(
        public int $lapanganId,
        public string $tanggal,
        public string $jamMulai,
        public string $jamSelesai,
        public string $nama,
        public string $noHp,
        public SumberBooking $source,
        public StatusPembayaran $statusPembayaran = StatusPembayaran::BelumBayar,
        public float $nominalDibayar = 0.0,
        public ?string $catatan = null,
        public string $dibuatOleh = 'Landing Page',
        public ?int $memberId = null,
        public ?int $jadwalId = null,
        public ?int $actorId = null,
    ) {}
}

<?php

namespace App\Services\DTO;

final readonly class GenerateResult
{
    public function __construct(
        public int $dibuat,
        public int $dilewati,
        public string $pesan,
    ) {}
}

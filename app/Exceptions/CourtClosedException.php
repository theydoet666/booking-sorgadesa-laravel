<?php

namespace App\Exceptions;

use App\Models\Lapangan;
use RuntimeException;
use Throwable;

class CourtClosedException extends RuntimeException
{
    public function __construct(
        public readonly Lapangan $lapangan,
        string $message = 'Lapangan sedang tutup atau dalam perawatan pada tanggal yang dipilih.',
        int $code = 422,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}

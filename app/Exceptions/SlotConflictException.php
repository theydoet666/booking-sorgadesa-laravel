<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class SlotConflictException extends RuntimeException
{
    public function __construct(
        string $message = 'Slot waktu pada lapangan yang Anda pilih sudah terisi. Silakan pilih jam atau lapangan lain.',
        int $code = 409,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}

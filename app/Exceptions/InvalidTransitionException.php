<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class InvalidTransitionException extends RuntimeException
{
    public function __construct(
        string $message = 'Perubahan status tidak diizinkan.',
        int $code = 422,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}

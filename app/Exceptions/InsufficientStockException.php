<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class InsufficientStockException extends RuntimeException
{
    public function __construct(
        string $message = 'Stok produk tidak mencukupi.',
        int $code = 422,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}

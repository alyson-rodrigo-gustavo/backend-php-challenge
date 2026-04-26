<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class NotFoundException extends RuntimeException
{
    public function __construct(string $message = 'Recurso não encontrado.', ?Throwable $previous = null)
    {
        parent::__construct($message, 404, $previous);
    }
}

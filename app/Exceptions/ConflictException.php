<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class ConflictException extends RuntimeException
{
    public function __construct(string $message = 'Conflito de dados.', ?Throwable $previous = null)
    {
        parent::__construct($message, 409, $previous);
    }
}

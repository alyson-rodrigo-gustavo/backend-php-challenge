<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class ExternalServiceException extends RuntimeException
{
    public function __construct(
        string $message = 'Erro ao comunicar com serviço externo',
        int $code = 503,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}

<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class RagServiceException extends RuntimeException
{
    private int $httpStatus;
    private string $errorTipo;

    public function __construct(
        string $message,
        int $httpStatus = 502,
        string $errorTipo = 'servidor',
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
        $this->httpStatus = $httpStatus;
        $this->errorTipo = $errorTipo;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    public function getErrorTipo(): string
    {
        return $this->errorTipo;
    }
}

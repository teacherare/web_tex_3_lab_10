<?php

namespace App\Services;

use RuntimeException;
use Throwable;

class WebPageFetchException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $httpStatus = null,
        public readonly bool $allowsUrlContextFallback = false,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}

<?php

namespace App\Exceptions;

use RuntimeException;

/** UGVOS refused a request or answered with something unreadable. Retrying helps only when $temporary. */
class UgvosApiException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $temporary = false)
    {
        parent::__construct($message);
    }
}

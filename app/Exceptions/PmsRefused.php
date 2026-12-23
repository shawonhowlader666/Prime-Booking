<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** The PMS understood the request and said no. Sending it again changes nothing. */
class PmsRefused extends RuntimeException
{
    public function __construct(string $message, public readonly int $status, public readonly ?string $reason = null)
    {
        parent::__construct($message);
    }
}

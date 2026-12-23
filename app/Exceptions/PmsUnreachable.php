<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** The PMS gave no usable answer. The same request can be sent again later. */
class PmsUnreachable extends RuntimeException
{
}

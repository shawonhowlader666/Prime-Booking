<?php

declare(strict_types=1);

namespace App\Services\Trips;

/** A Trip Board action that is not allowed right now. The message is shown to the member. */
class TripActionException extends \RuntimeException
{
}

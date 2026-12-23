<?php

namespace App\Exceptions;

use InvalidArgumentException;

/** The requested nights cannot be sold. The message is safe to show to staff. */
class NoRoomAvailable extends InvalidArgumentException {}

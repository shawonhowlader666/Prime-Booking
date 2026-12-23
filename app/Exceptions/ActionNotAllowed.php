<?php

namespace App\Exceptions;

use DomainException;

/** A business rule refused the action. The message is safe to show to staff. */
class ActionNotAllowed extends DomainException {}

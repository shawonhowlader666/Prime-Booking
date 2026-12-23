<?php

namespace App\Tenancy;

use App\Models\Hotel;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * The hotel the current request, job or command is working for.
 *
 * Resolution order: a hotel set explicitly, then the signed-in user's hotel.
 * When isolation is enforced (every signed-in route) and neither exists,
 * tenant queries return nothing instead of every hotel's rows.
 */
class TenantContext
{
    private ?int $hotelId = null;

    private bool $enforced = false;

    public function id(): ?int
    {
        if ($this->hotelId !== null) {
            return $this->hotelId;
        }

        // hasUser() never triggers a lookup, so scoping the User model cannot recurse.
        $userHotel = Auth::hasUser() ? Auth::user()?->hotel_id : null;

        return $userHotel ? (int) $userHotel : null;
    }

    /** The current hotel id, or an exception: callers must never guess a hotel. */
    public function requireId(): int
    {
        return $this->id() ?? throw new LogicException('No hotel is selected for this operation.');
    }

    public function hotel(): Hotel
    {
        return Hotel::findOrFail($this->requireId());
    }

    public function isEnforced(): bool
    {
        return $this->enforced;
    }

    /**
     * Run a callback for one hotel with isolation enforced, then restore the previous state.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function runFor(Hotel|int|null $hotel, callable $callback): mixed
    {
        [$previousId, $previousEnforced] = [$this->hotelId, $this->enforced];

        $this->hotelId = $hotel instanceof Hotel ? (int) $hotel->id : $hotel;
        $this->enforced = true;

        try {
            return $callback();
        } finally {
            [$this->hotelId, $this->enforced] = [$previousId, $previousEnforced];
        }
    }
}

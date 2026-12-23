<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Tenancy\TenantContext;

abstract class Controller
{
    /** The signed-in person's hotel. Throws when there is none: a hotel is never guessed. */
    protected function hotelId(): int
    {
        return app(TenantContext::class)->requireId();
    }

    protected function hotel(): Hotel
    {
        return app(TenantContext::class)->hotel();
    }
}

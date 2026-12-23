<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Trips\TripSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Admin → Trip Board → Settings can close the board. Admins still see it. */
class TripBoardEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(TripSettings::enabled() || $request->user()?->isAdmin(), 404);

        return $next($request);
    }
}

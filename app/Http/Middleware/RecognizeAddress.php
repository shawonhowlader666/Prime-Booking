<?php

namespace App\Http\Middleware;

use App\Support\HotelDomain;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Finds the hotel of the web address. An address we do not know gets nothing, not even a sign-in page. */
class RecognizeAddress
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        if (HotelDomain::isOurs($host) || (! app()->isProduction() && in_array($host, ['localhost', '127.0.0.1'], true))) {
            return $next($request);
        }

        $hotel = HotelDomain::find($host);
        // Prime Booking always calls the shared address.
        if (! $hotel || $request->is('api/v1/platform', 'api/v1/platform/*')) {
            return response('Not found', 404, ['Content-Type' => 'text/plain']);
        }
        if ($request->is(HotelDomain::PROOF_PATH)) {
            return response(HotelDomain::proof($hotel->domain), 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
        }
        HotelDomain::remember($request, $hotel);

        return $next($request);
    }
}

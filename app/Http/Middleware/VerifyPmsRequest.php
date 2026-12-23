<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Pms\RequestSigner;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only the PMS can call these routes: the request is signed with the shared secret and recent.
 * Both routes give the same result when a message is repeated, so request ids are not stored.
 */
class VerifyPmsRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('pms.secret');
        if (strlen($secret) < 32) {
            return response()->json(['success' => false, 'message' => 'The PMS connection is not set up.'], 503);
        }

        $timestamp = (string) $request->header('X-Prime-Timestamp');
        $requestId = (string) $request->header('X-Prime-Request-Id');

        if (! ctype_digit($timestamp) || ! preg_match('/^[A-Za-z0-9_-]{16,64}$/', $requestId)
            || abs(time() - (int) $timestamp) > config('pms.tolerance_seconds')
            || ! RequestSigner::verify(
                [$secret, config('pms.previous_secret')],
                (string) $request->header('X-Prime-Signature'),
                $timestamp, $requestId, $request->method(), $request->getRequestUri(), $request->getContent(),
            )) {
            return response()->json(['success' => false, 'message' => 'Invalid signature.'], 401);
        }

        return $next($request);
    }
}

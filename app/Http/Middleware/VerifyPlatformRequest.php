<?php

namespace App\Http\Middleware;

use App\Services\PrimeBooking\RequestSigner;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only Prime Booking can call the platform API. A request is accepted when it is signed with
 * the shared secret and is recent. A repeated change returns the first answer and runs once.
 */
class VerifyPlatformRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $settings = config('pms.prime_booking');
        if (strlen((string) $settings['secret']) < 32) {
            return $this->refuse(503, 'The Prime Booking connection is not set up.');
        }

        $timestamp = (string) $request->header('X-Prime-Timestamp');
        $requestId = (string) $request->header('X-Prime-Request-Id');
        $signature = (string) $request->header('X-Prime-Signature');

        if (! ctype_digit($timestamp) || ! preg_match('/^[A-Za-z0-9_-]{16,64}$/', $requestId)
            || abs(time() - (int) $timestamp) > $settings['tolerance_seconds']
            || ! RequestSigner::verify(
                [$settings['secret'], $settings['previous_secret']],
                $signature, $timestamp, $requestId, $request->method(), $request->getRequestUri(), $request->getContent(),
            )) {
            return $this->refuse(401, 'Invalid signature.');
        }

        return $request->isMethodSafe() ? $next($request) : $this->once($request, $requestId, $next);
    }

    private function once(Request $request, string $requestId, Closure $next): Response
    {
        $hash = hash('sha256', $request->getContent());

        // A request that never finished (server stopped half way) may be tried again.
        DB::table('platform_requests')->where('request_id', $requestId)
            ->whereNull('response_status')->where('created_at', '<', now()->subMinutes(2))->delete();

        try {
            DB::table('platform_requests')->insert([
                'request_id' => $requestId,
                'method' => $request->method(),
                'path' => substr($request->path(), 0, 255),
                'body_hash' => $hash,
                'created_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            $first = DB::table('platform_requests')->where('request_id', $requestId)->first();
            if (! $first || $first->response_status === null) {
                return $this->refuse(409, 'This request is still being processed.');
            }
            if ($first->body_hash !== $hash || $first->path !== $request->path() || $first->method !== $request->method()) {
                return $this->refuse(409, 'This request id was used for another request.');
            }

            return response(Crypt::decryptString($first->response_body), $first->response_status, [
                'Content-Type' => 'application/json',
                'X-Prime-Replayed' => 'true',
            ]);
        }

        $response = $next($request);
        $row = DB::table('platform_requests')->where('request_id', $requestId);

        // A server error is not an answer: let the same request be tried again.
        $response->getStatusCode() >= 500
            ? $row->delete()
            : $row->update([
                'response_status' => $response->getStatusCode(),
                'response_body' => Crypt::encryptString((string) $response->getContent()),
            ]);

        return $response;
    }

    private function refuse(int $status, string $message): Response
    {
        return response()->json(['success' => false, 'message' => $message], $status);
    }
}

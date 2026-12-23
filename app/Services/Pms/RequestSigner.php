<?php

declare(strict_types=1);

namespace App\Services\Pms;

/**
 * Signature used in both directions between Prime Booking and the PMS.
 *
 * HMAC-SHA256 over: timestamp, request id, method, path with query, raw body (joined by new lines).
 * Keep this identical to App\Services\PrimeBooking\RequestSigner in the PMS.
 */
class RequestSigner
{
    public static function sign(string $secret, string $timestamp, string $requestId, string $method, string $path, string $body): string
    {
        return hash_hmac('sha256', implode("\n", [$timestamp, $requestId, strtoupper($method), '/' . ltrim($path, '/'), $body]), $secret);
    }

    /** @param list<?string> $secrets Current secret first, then the previous one while rotating. */
    public static function verify(array $secrets, string $signature, string $timestamp, string $requestId, string $method, string $path, string $body): bool
    {
        foreach (array_filter($secrets) as $secret) {
            if (hash_equals(self::sign($secret, $timestamp, $requestId, $method, $path, $body), $signature)) {
                return true;
            }
        }

        return false;
    }
}

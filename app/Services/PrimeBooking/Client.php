<?php

namespace App\Services\PrimeBooking;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Sends signed requests to Prime Booking. */
class Client
{
    public function isConfigured(): bool
    {
        return config('pms.prime_booking.url') !== '' && strlen((string) config('pms.prime_booking.secret')) >= 32;
    }

    /** @param  string|null  $requestId  Reuse the id when retrying, so the change is applied once. */
    public function post(string $path, array $data, ?string $requestId = null): Response
    {
        $settings = config('pms.prime_booking');
        $path = '/api/v1/pms/'.ltrim($path, '/');
        $body = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $timestamp = (string) time();
        $requestId ??= (string) Str::uuid();
        // The signed path must be the path the receiver sees, including any base path in the URL.
        $signedPath = rtrim((string) parse_url($settings['url'], PHP_URL_PATH), '/').$path;

        return Http::timeout($settings['timeout_seconds'])
            ->withOptions(['allow_redirects' => false])
            ->acceptJson()
            ->withHeaders([
                'X-Prime-Timestamp' => $timestamp,
                'X-Prime-Request-Id' => $requestId,
                'X-Prime-Signature' => RequestSigner::sign($settings['secret'], $timestamp, $requestId, 'POST', $signedPath, $body),
            ])
            ->withBody($body, 'application/json')
            ->post($settings['url'].$path);
    }
}

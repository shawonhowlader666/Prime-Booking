<?php

declare(strict_types=1);

namespace App\Services\Pms;

use App\Exceptions\PmsRefused;
use App\Exceptions\PmsUnreachable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Sends signed requests to the PMS. */
class PmsClient
{
    public function isConfigured(): bool
    {
        return config('pms.url') !== '' && strlen((string) config('pms.secret')) >= 32;
    }

    /**
     * @param string $path Below /api/v1/platform, starting without a slash.
     * @return array<string,mixed> the decoded answer
     *
     * @throws PmsUnreachable when it may work later
     * @throws PmsRefused     when the PMS said no
     */
    public function send(string $method, string $path, array $data = [], ?float $timeout = null): array
    {
        if (! $this->isConfigured()) {
            throw new PmsUnreachable('The PMS connection is not set up. Set PMS_URL and PMS_SECRET on the server.');
        }

        $path      = '/api/v1/platform/' . $path;
        $body      = $data === [] ? '' : json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $timestamp = (string) time();
        $requestId = (string) Str::uuid();
        $timeout ??= (float) config('pms.timeout_seconds');
        // The signed path must be the path the receiver sees, including any base path in the URL.
        $signedPath = rtrim((string) parse_url(config('pms.url'), PHP_URL_PATH), '/') . $path;

        $request = Http::timeout($timeout)
            ->connectTimeout(min(3, $timeout))
            ->withOptions(['allow_redirects' => false])
            ->acceptJson()
            ->withHeaders([
                'X-Prime-Timestamp'  => $timestamp,
                'X-Prime-Request-Id' => $requestId,
                'X-Prime-Signature'  => RequestSigner::sign((string) config('pms.secret'), $timestamp, $requestId, $method, $signedPath, $body),
            ]);
        if ($body !== '') {
            $request->withBody($body, 'application/json');
        }

        try {
            $response = $request->send($method, config('pms.url') . $path);
        } catch (ConnectionException) {
            throw new PmsUnreachable('The PMS did not answer.');
        }

        $status = $response->status();
        if ($response->successful() && is_array($response->json())) {
            return $response->json();
        }
        if ($status === 401) {
            throw new PmsUnreachable('The PMS did not accept the signature. PMS_SECRET must be the same on both servers, and both clocks must be right.');
        }
        if ($status < 400 || $status >= 500 || in_array($status, [408, 429], true)) {
            throw new PmsUnreachable("The PMS could not answer (HTTP {$status}).");
        }

        // A validation answer lists its reasons; the first ones say more than the summary.
        $errors  = collect($response->json('errors') ?? [])->flatten()->filter(fn ($e) => is_string($e))->take(3)->implode(' ');
        $message = $errors !== '' ? $errors : (string) ($response->json('message') ?? "HTTP {$status}");

        throw new PmsRefused(Str::limit($message, 480), $status, $response->json('reason'));
    }
}

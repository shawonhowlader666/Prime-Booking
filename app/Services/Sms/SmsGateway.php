<?php

declare(strict_types=1);

namespace App\Services\Sms;

use App\Models\SiteSetting;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Sends one text message through the gateway chosen in Admin → Settings → SMS Gateway.
 * Every provider answers in its own way, often with HTTP 200 for a refusal, so the answer is read.
 */
class SmsGateway
{
    /** The address used when the admin left the box empty or it still holds another provider's address. */
    public const URLS = [
        'bulksmsbd'      => 'http://bulksmsbd.net/api/smsapi',
        'greenweb'       => 'http://api.greenweb.com.bd/api.php',
        'alphanet'       => 'https://api.sms.net.bd/sendsms',
        'sslcommerz_sms' => 'https://smsplus.sslwireless.com/api/v3/send-sms',
        'twilio'         => '',
        'custom_http'    => '',
    ];

    public function provider(): string
    {
        $provider = (string) SiteSetting::get('sms_provider', 'bulksmsbd');

        return isset(self::URLS[$provider]) ? $provider : 'custom_http';
    }

    public function url(): string
    {
        $url    = trim((string) SiteSetting::get('sms_api_url', (string) config('services.sms.api_url', '')));
        $others = array_diff(array_filter(self::URLS), [self::URLS[$this->provider()]]);

        return $url === '' || (in_array($url, $others, true) && self::URLS[$this->provider()] !== '') ? self::URLS[$this->provider()] : $url;
    }

    public function isConfigured(): bool
    {
        return $this->key() !== '' && $this->url() !== '';
    }

    /** 8801XXXXXXXXX for a Bangladeshi mobile, plain digits for other countries, null when it cannot be a number. */
    public static function number(string $phone): ?string
    {
        $digits = ltrim((string) preg_replace('/\D/', '', $phone), '0');
        if (preg_match('/^1[3-9]\d{8}$/', $digits)) {
            $digits = '880' . $digits;
        }

        return strlen($digits) >= 10 && strlen($digits) <= 15 ? $digits : null;
    }

    /** @return array{ok:bool, answer:string} */
    public function send(string $phone, string $message): array
    {
        $to = self::number($phone);
        if ($to === null) {
            return ['ok' => false, 'answer' => 'Not a valid phone number.'];
        }
        if (! $this->isConfigured()) {
            return ['ok' => false, 'answer' => 'The SMS gateway is not set up: save the API key first.'];
        }

        try {
            $response = $this->request($to, $message);
        } catch (\Throwable $e) {
            // The exception text can hold the address with the key in it.
            return ['ok' => false, 'answer' => 'The gateway could not be reached (' . class_basename($e) . ').'];
        }

        return ['ok' => $this->accepted($response), 'answer' => $this->clean($response)];
    }

    private function request(string $to, string $message): Response
    {
        $sender = (string) SiteSetting::get('sms_sender_id', (string) config('services.sms.sender_id', ''));
        $http   = Http::timeout(10)->connectTimeout(5);
        $url    = $this->url();

        return match ($this->provider()) {
            'bulksmsbd' => $http->asForm()->post($url, ['api_key' => $this->key(), 'type' => 'text', 'number' => $to, 'senderid' => $sender, 'message' => $message]),
            'greenweb'  => $http->asForm()->post($url, ['token' => $this->key(), 'to' => $to, 'message' => $message]),
            'alphanet'  => $http->asForm()->post($url, array_filter(['api_key' => $this->key(), 'msg' => $message, 'to' => $to, 'sender_id' => $sender === 'PrimeBooking' ? null : $sender])),
            'sslcommerz_sms' => $http->acceptJson()->post($url, ['api_token' => $this->key(), 'sid' => $sender, 'msisdn' => $to, 'sms' => $message, 'csms_id' => Str::lower(Str::random(18))]),
            'twilio'    => $http->withBasicAuth(Str::match('#/Accounts/([^/]+)/#', $url), $this->key())->asForm()->post($url, ['From' => $sender, 'To' => "+{$to}", 'Body' => $message]),
            default     => $http->get($url, ['api_key' => $this->key(), 'senderid' => $sender, 'number' => $to, 'message' => $message]),
        };
    }

    private function accepted(Response $response): bool
    {
        if (! $response->successful()) {
            return false;
        }
        $json = $response->json();
        $json = is_array($json) ? $json : [];

        return match ($this->provider()) {
            'bulksmsbd'      => (string) ($json['response_code'] ?? trim($response->body())) === '202',
            'greenweb'       => str_starts_with(strtolower(trim($response->body())), 'ok'),
            'alphanet'       => isset($json['error']) && (string) $json['error'] === '0',
            'sslcommerz_sms' => strtoupper((string) ($json['status'] ?? '')) === 'SUCCESS',
            default          => true,
        };
    }

    private function clean(Response $response): string
    {
        $text = trim((string) preg_replace('/\s+/', ' ', strip_tags($response->body())));

        return Str::limit(str_replace($this->key(), '***', "HTTP {$response->status()}: {$text}"), 280);
    }

    private function key(): string
    {
        return trim((string) SiteSetting::get('sms_api_key', (string) config('services.sms.api_key', '')));
    }
}

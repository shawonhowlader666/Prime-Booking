<?php

namespace App\Support;

use App\Models\Hotel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * A hotel's own web address. It decides whose name is shown and who may sign in there. It never
 * opens a hotel's data: that is always the hotel of the signed-in person (UseTenant).
 */
class HotelDomain
{
    public const PROOF_PATH = '.well-known/hotel-address';

    private const ATTRIBUTE = 'hotel_of_address';

    /** Lower case letters, numbers, dots and dashes with a real ending: no scheme, port, path or IP address. */
    public static function isValid(mixed $domain): bool
    {
        return is_string($domain) && strlen($domain) <= 191 && ! str_starts_with($domain, 'www.')
            && preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]{2,59})$/D', $domain) === 1;
    }

    /** Our own addresses can never belong to one hotel. */
    public static function isOurs(string $host): bool
    {
        $ours = array_filter([self::host(config('app.url')), self::host(config('pms.prime_booking.url'))]);

        return in_array(self::bare($host), array_map(self::bare(...), $ours), true);
    }

    public static function bare(string $host): string
    {
        return preg_replace('/^www\./', '', strtolower($host));
    }

    public static function find(string $host): ?Hotel
    {
        return Hotel::where('domain', self::bare($host))->whereNull('archived_at')->first();
    }

    public static function remember(Request $request, Hotel $hotel): void
    {
        $request->attributes->set(self::ATTRIBUTE, $hotel);
    }

    /** The hotel this request's address belongs to; null on the shared address. */
    public static function current(): ?Hotel
    {
        return request()->attributes->get(self::ATTRIBUTE);
    }

    /** Extra sign-in condition: on a hotel's own address only its own people are known. */
    public static function onlyItsPeople(): array
    {
        return ($hotel = self::current()) ? ['hotel_id' => $hotel->id] : [];
    }

    /** What our application answers on this address and nobody else can. */
    public static function proof(string $domain): string
    {
        return hash_hmac('sha256', 'hotel-address:'.$domain, (string) config('app.key'));
    }

    /**
     * Open the address the way a visitor does. DNS, website and certificate must all be right,
     * so a link with this address never leads the owner to an error page. An address that stops
     * working is given up after a day, and links use the shared address again.
     */
    public static function check(Hotel $hotel): bool
    {
        if (! $hotel->domain) {
            return false;
        }

        try {
            $answer = Http::withoutRedirecting()->connectTimeout(3)->timeout(5)->get('https://'.$hotel->domain.'/'.self::PROOF_PATH);
            $works = $answer->ok() && hash_equals(self::proof($hotel->domain), trim($answer->body()));
        } catch (Throwable) {
            $works = false;
        }

        if ($works) {
            $hotel->forceFill(['domain_ready_at' => now()])->save();
        } elseif ($hotel->domain_ready_at?->lt(now()->subDay())) {
            $hotel->forceFill(['domain_ready_at' => null])->save();
        }

        return $works;
    }

    private static function host(?string $url): ?string
    {
        return $url ? (parse_url($url, PHP_URL_HOST) ?: null) : null;
    }
}

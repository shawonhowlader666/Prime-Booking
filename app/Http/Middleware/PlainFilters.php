<?php

namespace App\Http\Middleware;

use Closure;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Search words, dates and page numbers in a web address can be anything a person or a robot typed.
 * What cannot be a real value is left out, so the page opens without that filter instead of failing.
 */
class PlainFilters
{
    private const DATES = ['from', 'to', 'day', 'date', 'start_date', 'check_in_date', 'check_out_date'];

    private const LAST_PAGE = 1_000_000;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            foreach ($request->query->all() as $key => $value) {
                if (! $this->usable((string) $key, $value)) {
                    $request->query->remove($key);
                }
            }
        }

        return $next($request);
    }

    private function usable(string $key, mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8')) {
            return false;
        }

        return match (true) {
            in_array($key, self::DATES, true) => $this->isDate($value, 'Y-m-d'),
            $key === 'month' => $this->isDate($value, 'Y-m'),
            $key === 'page' => ctype_digit($value) && strlen($value) <= 7 && $value >= 1 && $value <= self::LAST_PAGE,
            default => true,
        };
    }

    private function isDate(string $value, string $format): bool
    {
        $date = DateTimeImmutable::createFromFormat('!'.$format, $value);

        return $date && $date->format($format) === $value && $date->format('Y') >= 1900 && $date->format('Y') <= 2200;
    }
}

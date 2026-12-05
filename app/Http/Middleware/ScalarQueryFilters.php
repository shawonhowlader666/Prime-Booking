<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * List filters (search, status, sort, dates...) are single values.
 * A crafted URL such as ?search[]=x would reach trim()/LIKE as an array
 * and end in a server error, so array values for these keys are dropped.
 */
class ScalarQueryFilters
{
    private const KEYS = [
        'search', 'q', 'status', 'sort', 'direction', 'payment_status', 'payment_method',
        'role', 'type', 'city', 'category', 'start_date', 'end_date', 'from', 'to',
        'tab', 'period', 'month', 'date', 'year', 'days', 'page', 'per_page',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        foreach (self::KEYS as $key) {
            if (is_array($request->query->all()[$key] ?? null)) {
                $request->query->remove($key);
            }
        }

        return $next($request);
    }
}

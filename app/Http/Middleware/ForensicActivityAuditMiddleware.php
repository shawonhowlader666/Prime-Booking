<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Notes who changed something and which fields they sent. Values are never stored here:
 * forms carry passwords, ID numbers and gateway keys.
 */
class ForensicActivityAuditMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $user = $request->user();

        if ($user?->hotel_id && ! $request->isMethodSafe() && $response->getStatusCode() < 400) {
            rescue(fn () => AuditLog::create([
                'hotel_id' => $user->hotel_id,
                'user_id' => $user->id,
                'action' => substr($request->method().' '.$request->path(), 0, 50),
                'entity_type' => 'HTTP_REQUEST',
                'new_values' => [
                    'path' => $request->path(),
                    'status' => $response->getStatusCode(),
                    'fields' => array_values(array_diff(array_keys($request->request->all()), ['_token', '_method'])),
                    'support_actor' => $request->hasSession() ? $request->session()->get('support_actor') : null,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
                'created_at' => now(),
            ]));
        }

        return $response;
    }
}

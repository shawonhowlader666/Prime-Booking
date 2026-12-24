<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = session('locale', $request->cookie('locale', 'en'));

        // Admin and vendor panels always render in English. Their Bangla mode is switched
        // in the browser (public/js/panel-i18n.js) from that English text, so a Bangla
        // locale picked on the public site must not leak into the panels' English mode.
        if ($request->routeIs('admin.*', 'vendor.*', 'two-factor.*')) {
            $locale = 'en';
        }

        // Bangla at its own address. A visitor who comes from a Bangla search and has not chosen a
        // language keeps Bangla on the next pages.
        if ($request->routeIs('trip-board.bn.*')) {
            $locale = 'bn';
            if (! session()->has('locale') && ! $request->cookie('locale')) {
                session()->put('locale', 'bn');
            }
        }

        App::setLocale($locale);

        return $next($request);
    }
}

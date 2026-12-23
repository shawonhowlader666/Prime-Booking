<?php

use App\Exceptions\ActionNotAllowed;
use App\Exceptions\NoRoomAvailable;
use App\Http\Middleware\EnterpriseSecurityHeadersMiddleware;
use App\Http\Middleware\ForensicActivityAuditMiddleware;
use App\Http\Middleware\RecognizeAddress;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\UseTenant;
use App\Http\Middleware\VerifyPlatformRequest;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(EnterpriseSecurityHeadersMiddleware::class);
        $middleware->append(RecognizeAddress::class);
        $middleware->web(append: SetLocale::class);
        $middleware->alias([
            'tenant' => UseTenant::class,
            'platform' => VerifyPlatformRequest::class,
            'activity' => ForensicActivityAuditMiddleware::class,
        ]);
        // The signature and the hotel are checked before any record named in the URL is looked up.
        $middleware->prependToPriorityList(SubstituteBindings::class, VerifyPlatformRequest::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, UseTenant::class);

        $middleware->redirectTo(guests: '/login', users: '/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([ActionNotAllowed::class, NoRoomAvailable::class]);

        // Business rules are answers for the person at the desk, not server errors.
        $refuse = fn (Throwable $e, Request $request) => $request->is('api/*') || $request->expectsJson()
            ? response()->json(['success' => false, 'message' => $e->getMessage()], 422)
            : back()->withInput()->withErrors(['action' => $e->getMessage()]);
        $exceptions->render(fn (ActionNotAllowed $e, Request $request) => $refuse($e, $request));
        $exceptions->render(fn (NoRoomAvailable $e, Request $request) => $refuse($e, $request));
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
    })->create();

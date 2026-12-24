<?php

use Carbon\CarbonInterval;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Session cookies and CSRF checks for requests from our own frontend.
        $middleware->statefulApi();

        // Render's proxy handles HTTPS, so believe it about the protocol and the caller's address.
        // Only the last X-Forwarded-For entry is used, which a client cannot fake. It is a proxy's
        // address, not the visitor's, so rate limits must not rely on the IP alone.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);

        // There is no login page to redirect guests to: they get a 401.
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // The default 404 message names the model class.
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'Not found.'], 404)
            : null);
        // The default is only "Too Many Attempts.", which does not say how long to wait.
        $exceptions->render(function (ThrottleRequestsException $e) {
            $wait = CarbonInterval::seconds((int) $e->getHeaders()['Retry-After'])->cascade()->forHumans(['parts' => 2]);

            return response()->json(['message' => "Too many attempts. Try again in {$wait}."], 429, $e->getHeaders());
        });
    })->create();

<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                // ->prefix('api')
                ->group(base_path('routes/LabApi.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/');
        $middleware->throttleApi('api');

        // routes/LabApi.php is registered under the "web" middleware group, so
        // /laboratory/* was also behind session CSRF. Its consumers are the
        // dashboard's own JS, which authenticates with the Sanctum bearer token
        // exactly like /api/* - so those calls only worked while a live browser
        // session still matched the token baked into the page at render time.
        // Once the session rotated or expired the bearer token was still valid
        // but the POSTs (a lab request from the consultation screen, a result
        // saved by the laboratory) failed with "CSRF token mismatch". Nothing
        // here authenticates from a cookie, so CSRF adds no protection to them -
        // exempt the prefix, matching how /api/* already behaves.
        $middleware->validateCsrfTokens(except: [
            'laboratory/*',
        ]);

        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Access denied'], 401);
            }
        });
    })->create();
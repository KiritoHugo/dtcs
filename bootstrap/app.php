<?php

use App\Http\Middleware\EnsureOtpVerified;
use App\Http\Middleware\EnsureSessionUnlocked;
use App\Http\Middleware\EnsureSingleSessionActive;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust Railway's reverse proxy so Laravel correctly detects HTTPS
        $middleware->trustProxies(
            at: '*',
            headers: SymfonyRequest::HEADER_X_FORWARDED_FOR
                | SymfonyRequest::HEADER_X_FORWARDED_HOST
                | SymfonyRequest::HEADER_X_FORWARDED_PORT
                | SymfonyRequest::HEADER_X_FORWARDED_PROTO
        );

        // Enforce active-account validation, single active session, session inactivity timeout, session lock & request telemetry on web requests
        $middleware->web(append: [
            \App\Http\Middleware\RecordSystemRequestMetrics::class,
            EnsureUserIsActive::class,
            EnsureSingleSessionActive::class,
            \App\Http\Middleware\EnsureSessionInactivity::class,
            EnsureSessionUnlocked::class,
            \App\Http\Middleware\EnsureMaintenanceMode::class,
        ]);

        // Register route middleware aliases
        $middleware->alias([
            'role'                 => RoleMiddleware::class,
            'permission'           => \App\Http\Middleware\EnsurePermission::class,
            'otp.verified'         => EnsureOtpVerified::class,
            'prevent.back.history' => \App\Http\Middleware\PreventBackHistory::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash([
            'current_password',
            'password',
            'password_confirmation',
            'print_password',
            'print_password_confirmation',
            'new_print_password',
            'new_print_password_confirmation',
        ]);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response, \Throwable $e, Request $request) {
            if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
                $response->headers->set('Pragma', 'no-cache');
                $response->headers->set('Expires', '0');
            }
            return $response;
        });
    })->create();
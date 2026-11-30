<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventBackHistory
{
    /**
     * Handle an incoming request.
     *
     * Injects strict HTTP caching prevention headers on authenticated responses
     * to prevent browsers from caching protected dashboards, medical records, and
     * clinical data in disk cache, memory cache, or BFCache.
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            /** @var Response $response */
            $response = $next($request);
        } catch (AuthenticationException $e) {
            $redirectUrl = $e->redirectTo($request) ?? route('login');
            $response = redirect()->guest($redirectUrl);
        }

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}

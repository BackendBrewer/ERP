<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecureResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Content-Security-Policy', "base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'");
        $camera = $response->isSuccessful() && (
            ($request->routeIs('attendance.students') && !$request->filled('class_id'))
            || $request->routeIs('coordinator.attendance.face')
        )
            ? '(self)'
            : '()';
        $location = $request->routeIs('settings.academy') ? '(self)' : '()';
        $headers->set('Permissions-Policy', "camera={$camera}, microphone=(), geolocation={$location}");
        if (! $headers->has('Referrer-Policy')) {
            $headers->set('Referrer-Policy', 'same-origin');
        }
        if ($request->isSecure() && app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if ($request->hasSession() && ($request->user() || str_contains($headers->get('Content-Type', ''), 'text/html'))) {
            $headers->addCacheControlDirective('private');
            $headers->addCacheControlDirective('no-store');
        }

        return $response;
    }
}

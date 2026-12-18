<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireLocalWhatsApp
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            in_array($request->getHost(), ['localhost', '127.0.0.1', '[::1]'], true)
                && in_array($request->ip(), ['127.0.0.1', '::1'], true)
                && ! $request->headers->has('Forwarded')
                && ! $request->headers->has('X-Forwarded-For')
                && ! $request->headers->has('X-Forwarded-Host')
                && ! $request->headers->has('X-Forwarded-Proto'),
            403
        );

        return $next($request);
    }
}

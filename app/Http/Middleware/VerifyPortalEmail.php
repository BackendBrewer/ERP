<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyPortalEmail
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (config('auth.require_verified_email') || ($user && ! $user->academy_id && ! $user->hasRole('Superadmin'))) {
            return app(EnsureEmailIsVerified::class)->handle($request, $next);
        }

        return $next($request);
    }
}

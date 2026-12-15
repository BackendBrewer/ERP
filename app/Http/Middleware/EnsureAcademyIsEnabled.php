<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAcademyIsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->canAccessAcademy() === false) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Your account or academy is unavailable. Contact your administrator.',
            ]);
        }

        return $next($request);
    }
}

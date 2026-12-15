<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn () => Password::min(12)->max(72)->rules([
            function ($attribute, $value, $fail): void {
                if (strlen($value) > 72) {
                    $fail('The password must not exceed 72 bytes.');
                }
            },
        ]));

        RateLimiter::for('authentication', fn (Request $request) => Limit::perMinute(
            $request->routeIs('login.attempt') ? 30 : 8,
        )->by($request->route()->getName().'|'.$request->ip()));
        RateLimiter::for('live-search', fn (Request $request) => Limit::perMinute(90)->by($request->user()->id));
        RateLimiter::for('reports', fn (Request $request) => Limit::perMinute(20)->by($request->user()->id));

        Gate::before(function ($user, $ability) {
            if ($user->hasRole('Superadmin') || $user->hasRole('Principal')) {
                return true;
            }
        });
    }
}

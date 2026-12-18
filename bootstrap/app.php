<?php

use App\Http\Middleware\EnsureAcademyIsEnabled;
use App\Http\Middleware\RequireAcademy;
use App\Http\Middleware\SecureResponse;
use App\Http\Middleware\VerifyPortalEmail;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(SecureResponse::class);
        $middleware->web(append: [EnsureAcademyIsEnabled::class]);
        $middleware->authenticateSessions();
        $middleware->trustHosts(
            at: fn () => ['^'.preg_quote((string) parse_url(config('app.url'), PHP_URL_HOST), '/').'$'],
            subdomains: false,
        );

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'academy' => RequireAcademy::class,
            'verified' => VerifyPortalEmail::class,
        ]);
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['principal_password', 'card_qr']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if ($response->getStatusCode() < 400 || $request->is('api/*') || $request->expectsJson()
                || str_contains($response->headers->get('Content-Type', ''), 'json')) {
                return $response;
            }

            $response->setContent(view('errors.portal', ['status' => $response->getStatusCode()])->render());
            $response->headers->set('Content-Type', 'text/html; charset=UTF-8');
            $response->headers->remove('Content-Length');

            return $response;
        });
    })->create();

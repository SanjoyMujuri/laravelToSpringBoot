<?php

use App\Http\Middleware\JwtMiddleware;
use App\Http\Middleware\PermissionRedirectMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\TwofaMiddleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpFoundation\Request;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\RateLimiter;

use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware) {

        // ✅ TRUST PROXY (FIXED FOR LARAVEL 12.61 + SYMFONY 7)
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR |
            Request::HEADER_X_FORWARDED_HOST |
            Request::HEADER_X_FORWARDED_PORT |
            Request::HEADER_X_FORWARDED_PROTO |
            Request::HEADER_X_FORWARDED_PREFIX
        );

        // ✅ CSRF: Only exclude the Livewire upload endpoint (signed URL protects it)
        // $middleware->validateCsrfTokens(except: [
        //     'livewire/upload-file',
        // ]);
    

        // ✅ ALIASES
        $middleware->alias([
            '2fa' => TwofaMiddleware::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'permission.redirect' => PermissionRedirectMiddleware::class,
            'jwt' => JwtMiddleware::class,
        ]);

        // ✅ WEB MIDDLEWARE
        $middleware->web(append: [
            // \App\Http\Middleware\PageVisitlog::class, // Disabled as requested
            \App\Http\Middleware\DetectSessionTimeout::class,
            \App\Http\Middleware\SetPermissionTeamId::class,
            \App\Http\Middleware\SecurityHeaders::class, // ✅ Security headers fix
        ]);
    })

    ->booted(function () {
        // ✅ RATE LIMITERS — Named, IP-based. Safe for 20,000+ users.
        // Each IP gets its own independent counter.
        RateLimiter::for('login', function (HttpRequest $request) {
            return Limit::perMinute(5, 2)->by($request->ip());
        });

        RateLimiter::for('captcha', function (HttpRequest $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('otp', function (HttpRequest $request) {
            return Limit::perMinute(5, 2)->by($request->ip());
        });

        RateLimiter::for('forgot', function (HttpRequest $request) {
            return Limit::perMinute(5, 2)->by($request->ip());
        });
    })

    ->withExceptions(function (Exceptions $exceptions) {
        // $exceptions->render(function (\Throwable $e, $request) {
    
        //     dd([
        //         'message' => $e->getMessage(),
        //         'code' => $e->getCode(),
        //         'file' => $e->getFile(),
        //         'line' => $e->getLine(),
        //         'trace' => $e->getTrace(),
        //         'previous' => $e->getPrevious(),
        //         'full' => $e,   // entire exception object
        //     ]);
        // });
        $exceptions->render(function (MethodNotAllowedHttpException $e, HttpRequest $request) {
            if ($request->isMethod('GET')) {
                return response()->view('errors.404', [], 404);
            }
        });
    })
    ->create();

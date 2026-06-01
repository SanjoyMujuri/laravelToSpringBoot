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
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware) {

        // ✅ TRUST PROXY (CRITICAL FOR HTTPS + LIVEWIRE)
        $middleware->trustProxies(
            at: '*',
            headers: \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_ALL
        );

        // ✅ ALIASES
        $middleware->alias([
            '2fa' => TwofaMiddleware::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'permission.redirect' => PermissionRedirectMiddleware::class,
            'jwt' => JwtMiddleware::class,
        ]);

        // ✅ WEB MIDDLEWARE APPEND
        $middleware->web(append: [
            \App\Http\Middleware\PageVisitlog::class,
            \App\Http\Middleware\DetectSessionTimeout::class,
            \App\Http\Middleware\SetPermissionTeamId::class,
        ]);
    })

    ->withExceptions(function (Exceptions $exceptions) {
        //
    })

    ->create();

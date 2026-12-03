<?php

use App\Http\Middleware\EnforceUserSanction;
use App\Http\Middleware\EnsureCompanyPortalProfile;
use App\Http\Middleware\EnsureUserHasPermission;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetPublicLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Railway terminates TLS before forwarding the request to Laravel.
        // Trust its proxy headers so URLs, Vite assets and redirects use HTTPS.
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: ['webhooks/culqi', 'webhooks/mercadopago']);
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'permission' => EnsureUserHasPermission::class,
            'company.profile' => EnsureCompanyPortalProfile::class,
        ]);
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureCompanyPortalProfile::class);
        $middleware->appendToGroup('web', EnforceUserSanction::class);
        $middleware->appendToGroup('web', SetPublicLocale::class);
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

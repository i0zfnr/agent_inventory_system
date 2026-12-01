<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\MaintenanceAccessMiddleware;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: ['stripe/webhook']);
        $middleware->redirectUsersTo(fn (Request $request): string => match ($request->user()?->role) {
            'admin' => route('admin.dashboard'),
            'staff' => route('staff.dashboard'),
            'agent' => route('agent.dashboard'),
            default => route('admin.dashboard'),
        });
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'maintenance.access' => MaintenanceAccessMiddleware::class,
        ]);

        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

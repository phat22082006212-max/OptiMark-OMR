<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'permission' => \App\Http\Middleware\PermissionMiddleware::class,
            'force.password' => \App\Http\Middleware\EnsurePasswordIsChanged::class,
            'no.repeat' => \App\Http\Middleware\PreventRepeatedRequests::class,
        ]);

        // Trần request toàn cục cho mọi route web (chặn spam/flood).
        $middleware->appendToGroup('web', 'throttle:global');

        // Chống bấm nút liên tục: dedup mọi request ghi (POST/PUT/PATCH/DELETE) trùng trong 2 giây.
        $middleware->appendToGroup('web', 'no.repeat');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

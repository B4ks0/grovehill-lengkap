<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\RestrictParentPortal::class,
            \App\Http\Middleware\ArchiveMonthlyRecaps::class,
            \App\Http\Middleware\EnsureMonthlyPartnerBilling::class,
        ]);
        // Endpoint upload gambar paket dipanggil server-ke-server (panel Django) dgn
        // proteksi token — bukan form browser — jadi dikecualikan dari CSRF.
        $middleware->validateCsrfTokens(except: [
            'portal/paket/upload-image',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

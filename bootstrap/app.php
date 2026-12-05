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
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => App\Http\Middleware\AdminMiddleware::class,
        ]);
        // Pengganti cron: lepas kursi kedaluwarsa maks. sekali per menit, sesudah respons terkirim.
        $middleware->web(append: [App\Http\Middleware\RapikanPemesanan::class]);
        // User yang sudah login dan membuka /login atau /register diarahkan ke dashboard.
        $middleware->redirectUsersTo(fn () => auth()->user()?->isAdmin() ? route('admin.dashboard') : route('user.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

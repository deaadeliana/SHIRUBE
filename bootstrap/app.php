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
    $middleware->alias([
        'admin' => \App\Http\Middleware\EnsureAdmin::class,
    ]);

    // Mengikat sesi pada kata sandi yang sedang berlaku, supaya
    // mengganti kata sandi benar-benar mengeluarkan perangkat lain.
    $middleware->web(append: [
        \Illuminate\Session\Middleware\AuthenticateSession::class,

        // Menghitung hari berturut-turut pengguna membuka situs
        \App\Http\Middleware\CatatStreak::class,
    ]);

    // Pengguna yang sudah masuk tidak perlu melihat
    // formulir daftar maupun formulir masuk lagi.
    $middleware->redirectUsersTo(function ($request) {
        return $request->user()?->is_admin
            ? route('admin.dashboard')
            : route('progres');
    });
    })
    
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

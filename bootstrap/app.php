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
            'student' => \App\Http\Middleware\StudentMiddleware::class,
            'lecturer' => \App\Http\Middleware\LecturerMiddleware::class,
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            // The admin screens that manage department content — open to the
            // admins who run a department, closed to the system admin.
            'manages-modules' => \App\Http\Middleware\ManagesModulesMiddleware::class,
            // Students and lecturers only — the admin area has no chat screen.
            'chat' => \App\Http\Middleware\ChatMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
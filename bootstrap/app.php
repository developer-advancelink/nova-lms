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
        // Every web request, before anything renders. It has to run after the
        // session has started, which is what appending to the web group gets
        // us -- a global middleware would run too early to read the choice.
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
        ]);

        $middleware->alias([
            'student' => \App\Http\Middleware\StudentMiddleware::class,
            'lecturer' => \App\Http\Middleware\LecturerMiddleware::class,
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            // The admin screens that manage department content — open to the
            // admins who run a department, closed to the system admin.
            'manages-modules' => \App\Http\Middleware\ManagesModulesMiddleware::class,
            // Students and lecturers only — the admin area has no chat screen.
            'chat' => \App\Http\Middleware\ChatMiddleware::class,
            'profiling' => \App\Http\Middleware\ProfilingMiddleware::class,
            'counsellor' => \App\Http\Middleware\CounsellorMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
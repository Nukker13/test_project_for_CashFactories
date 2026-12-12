<?php

use Illuminate\Database\QueryException;
use Illuminate\Database\SQLiteDatabaseDoesNotExistException;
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
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Нет файла SQLite или не выполнены миграции → понятная инструкция вместо stack trace (§6.6).
        $exceptions->render(function (Throwable $e) {
            $missingDb = $e instanceof SQLiteDatabaseDoesNotExistException
                || ($e instanceof QueryException && preg_match('/no such table|unable to open database|Database file at path/i', $e->getMessage()));

            if ($missingDb) {
                return response()->view('errors.database', [], 503);
            }
        });
    })->create();

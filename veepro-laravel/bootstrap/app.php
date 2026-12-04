<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use App\Http\Middleware\EnsureAdmin;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin' => EnsureAdmin::class]);
        $middleware->redirectGuestsTo(fn (): string => route('admin.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $exception, Request $request) {
            $databaseFailure = $exception instanceof QueryException
                || $exception instanceof \PDOException
                || $exception->getPrevious() instanceof \PDOException
                || $exception->getPrevious() instanceof QueryException;

            if ($databaseFailure && $request->is('admin/*')) {
                if ($request->expectsJson()) {
                    return response()->json(['status' => 'unavailable', 'dependency' => 'database'], 503);
                }

                return response('Database unavailable', 503, ['Content-Type' => 'text/plain; charset=UTF-8']);
            }

            if (! $request->is('api/*')) {
                return null;
            }

            if ($databaseFailure) {
                return response()->json(['status' => 'unavailable', 'dependency' => 'database'], 503);
            }

            return null;
        });
    })->create();

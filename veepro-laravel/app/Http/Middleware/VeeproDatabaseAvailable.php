<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class VeeproDatabaseAvailable
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            DB::select('SELECT 1 AS connection_check');
            return $next($request);
        } catch (Throwable $exception) {
            if (! $this->isDatabaseFailure($exception)) {
                throw $exception;
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['status' => 'unavailable', 'dependency' => 'database'], 503);
            }

            return response('Database unavailable', 503, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }
    }

    private function isDatabaseFailure(Throwable $exception): bool
    {
        if ($exception instanceof QueryException || $exception instanceof \PDOException) {
            return true;
        }

        return $exception->getPrevious() instanceof \PDOException
            || $exception->getPrevious() instanceof QueryException;
    }
}

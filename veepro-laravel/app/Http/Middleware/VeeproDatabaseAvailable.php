<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class VeeproDatabaseAvailable
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            DB::select('SELECT 1 AS connection_check');
        } catch (Throwable) {
            return response()->json(['status' => 'unavailable', 'dependency' => 'database'], 503);
        }

        return $next($request);
    }
}

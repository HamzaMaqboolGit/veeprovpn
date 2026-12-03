<?php

namespace App\Http\Middleware;

use App\Services\VeeproAuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VeeproAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = (string) $request->header('Authorization');
        $user = str_starts_with($header, 'Bearer ')
            ? app(VeeproAuthService::class)->userFromAccessToken(substr($header, 7))
            : null;
        if (! $user) return response()->json(['message' => 'Authentication required'], 401);
        $request->attributes->set('veepro_user', $user);
        return $next($request);
    }
}

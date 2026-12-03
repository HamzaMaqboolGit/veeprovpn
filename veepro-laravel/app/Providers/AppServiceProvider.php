<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Laravel merges its framework connection defaults into the application
        // config. VEEPRO is intentionally MySQL-only, so remove those unused
        // drivers before any database manager or model can resolve a connection.
        $mysql = config('database.connections.mysql');
        config()->set('database.connections', ['mysql' => $mysql]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();
            return Limit::perMinute(120)->by((string) $key);
        });
        RateLimiter::for('admin-login', function (Request $request): Limit {
            $email = strtolower(trim((string) $request->input('email', 'unknown')));
            return Limit::perMinute(10)->by($email.'|'.$request->ip());
        });
    }
}

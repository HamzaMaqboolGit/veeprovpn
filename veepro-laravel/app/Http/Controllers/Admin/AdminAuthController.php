<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminAuthController
{
    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();
        if (!$user || !Hash::check($credentials['password'], (string) $user->passwordHash)) {
            $this->recordAttempt($credentials['email'], $request, false);
            return back()->withErrors(['email' => 'The supplied credentials are invalid.'])->withInput();
        }

        $isAdmin = $user->roles()->whereIn('name', ['ADMIN', 'SUPER_ADMIN'])->exists();
        if (!$isAdmin) {
            $this->recordAttempt($credentials['email'], $request, false);
            return back()->withErrors(['email' => 'This account is not an administrator.'])->withInput();
        }

        // VEEPRO's legacy User table has no remember_token column. Use a
        // normal database-backed session instead of Laravel's remember
        // provider, which would try to persist that missing column.
        Auth::login($user, false);
        $request->session()->regenerate();
        $this->recordAttempt($user->email, $request, true);
        DB::table('AuditLog')->insert([
            'id' => (string) Str::uuid(),
            'userId' => $user->id,
            'action' => 'LOGIN',
            'entity' => 'User',
            'entityId' => $user->id,
            'metadata' => json_encode(['channel' => 'admin-web'], JSON_UNESCAPED_SLASHES),
            'createdAt' => now(),
        ]);
        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }

    private function recordAttempt(string $email, Request $request, bool $successful): void
    {
        DB::table('LoginAttempt')->insert([
            'id' => (string) Str::uuid(),
            'email' => strtolower(trim($email)),
            'ipAddress' => $request->ip(),
            'successful' => $successful,
            'attemptedAt' => now(),
        ]);
    }
}

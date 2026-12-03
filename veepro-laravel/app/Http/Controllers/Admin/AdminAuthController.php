<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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
            return back()->withErrors(['email' => 'The supplied credentials are invalid.'])->withInput();
        }

        $isAdmin = $user->roles()->whereIn('name', ['ADMIN', 'SUPER_ADMIN'])->exists();
        if (!$isAdmin) {
            return back()->withErrors(['email' => 'This account is not an administrator.'])->withInput();
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
}

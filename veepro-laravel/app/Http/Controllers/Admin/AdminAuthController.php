<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminAuthController
{
    public function accountSettings()
    {
        return view('admin.account-settings', ['administrator' => auth()->user()]);
    }

    public function updateAccountSettings(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191', 'unique:User,email,'.$user->id.',id'],
            'currentPassword' => ['nullable', 'string'],
            'newPassword' => ['nullable', 'string', 'min:12', 'confirmed'],
        ]);
        if (!empty($data['newPassword'])) {
            if (!Hash::check((string) ($data['currentPassword'] ?? ''), (string) $user->passwordHash)) {
                throw ValidationException::withMessages(['currentPassword' => 'The current password is incorrect.']);
            }
        }
        $updates = ['name' => trim($data['name']), 'email' => strtolower(trim($data['email'])), 'updatedAt' => now()];
        if (!empty($data['newPassword'])) $updates['passwordHash'] = Hash::make($data['newPassword']);
        DB::table('User')->where('id', $user->id)->update($updates);
        $this->auditAccountChange($user->id, array_keys($updates));
        return redirect()->route('admin.account-settings')->with('status', 'Account settings saved.');
    }

    private function auditAccountChange(string $userId, array $fields): void
    {
        DB::table('AuditLog')->insert(['id' => (string) Str::uuid(), 'userId' => $userId, 'action' => 'UPDATE', 'entity' => 'User', 'entityId' => $userId, 'metadata' => json_encode(['channel' => 'account-settings', 'fields' => array_values(array_diff($fields, ['passwordHash']))], JSON_UNESCAPED_SLASHES), 'createdAt' => now()]);
    }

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

<?php

namespace App\Services;

use App\Models\User;
use App\Models\GuestAccount;
use App\Models\Package;
use App\Models\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VeeproAuthService
{
    public function register(string $email, string $password, string $name): array
    {
        $email = strtolower(trim($email));
        if (User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'Email is already registered.']);
        }

        $id = Str::random(25);
        User::query()->create([
            'id' => $id,
            'email' => $email,
            'name' => trim($name),
            'passwordHash' => Hash::make($password),
            'createdAt' => now(),
            'updatedAt' => now(),
        ]);

        return $this->issue($id, $email, false);
    }

    public function login(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        $user = User::query()->where('email', $email)->first();
        if (! $user || ! $user->passwordHash || ! Hash::check($password, $user->passwordHash)) {
            throw ValidationException::withMessages(['email' => 'Invalid credentials.']);
        }

        return $this->issue($user->id, $user->email, false);
    }

    public function guest(string $installationId): array
    {
        $enabled = $this->setting('guestAccessEnabled', true);
        if (! $enabled) throw ValidationException::withMessages(['installationId' => 'Guest access is disabled.']);

        $existing = GuestAccount::query()->where('installationId', $installationId)->first();
        if ($existing && $existing->status === 'ACTIVE' && now()->lt($existing->expiresAt)) {
            $existing->forceFill(['lastActiveAt' => now()])->save();
            $user = User::query()->find($existing->userId);
            if (!$user) throw ValidationException::withMessages(['installationId' => 'Guest account is incomplete.']);
            return $this->issue($user->id, $user->email, true, $existing->id);
        }

        $slug = (string) $this->setting('guestPackageSlug', 'free');
        $package = Package::query()->where('slug', $slug)->where('active', true)->first()
            ?? Package::query()->where('active', true)->orderBy('displayOrder')->first();
        if (! $package) throw ValidationException::withMessages(['installationId' => 'No active guest package is configured.']);

        $userId = Str::random(25);
        $guestId = Str::random(25);
        $email = 'guest_'.Str::lower(Str::random(24)).'@guest.invalid';
        $rawToken = Str::random(64);
        $days = (int) $this->setting('guestSessionDurationDays', 30);
        $allowance = (float) $this->setting('guestBandwidthGb', 1);

        DB::transaction(function () use ($userId, $guestId, $email, $installationId, $package, $rawToken, $days, $allowance): void {
            User::query()->create(['id' => $userId, 'email' => $email, 'name' => 'Guest account', 'createdAt' => now(), 'updatedAt' => now()]);
            GuestAccount::query()->create([
                'id' => $guestId,
                'userId' => $userId,
                'installationId' => $installationId,
                'sessionTokenHash' => hash('sha256', $rawToken),
                'packageId' => $package->id,
                'bandwidthAllowanceBytes' => (int) round($allowance * 1024 * 1024 * 1024),
                'expiresAt' => now()->addDays($days),
                'status' => 'ACTIVE',
                'createdAt' => now(),
                'lastActiveAt' => now(),
            ]);
        });

        return $this->issue($userId, $email, true, $guestId, $rawToken);
    }

    public function refresh(string $sessionToken): array
    {
        $session = Session::query()->where('tokenHash', hash('sha256', $sessionToken))->first();
        if (! $session || $session->revokedAt || now()->gte($session->expiresAt)) {
            throw ValidationException::withMessages(['sessionToken' => 'Session expired.']);
        }
        $session->forceFill(['revokedAt' => now()])->save();
        $user = User::query()->find($session->userId);
        if (!$user) throw ValidationException::withMessages(['sessionToken' => 'Session user no longer exists.']);
        $guestId = GuestAccount::query()->where('userId', $user->id)->value('id');
        return $this->issue($user->id, $user->email, (bool) $guestId, $guestId);
    }

    public function logout(string $sessionToken): array
    {
        $session = Session::query()->where('tokenHash', hash('sha256', $sessionToken))->whereNull('revokedAt')->first();
        Session::query()->where('tokenHash', hash('sha256', $sessionToken))->whereNull('revokedAt')->update(['revokedAt' => now()]);
        if ($session) {
            DB::table('AuditLog')->insert([
                'id' => (string) Str::uuid(), 'userId' => $session->userId, 'action' => 'LOGOUT',
                'entity' => 'AUTH', 'entityId' => $session->userId, 'createdAt' => now(),
            ]);
        }
        return ['ok' => true];
    }

    public function userFromAccessToken(string $token): ?object
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;
        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', "$encodedHeader.$encodedPayload", (string) config('app.key'), true)), '+/', '-_'), '=');
        if (! hash_equals($expected, $encodedSignature)) return null;
        $payload = json_decode(base64_decode(strtr($encodedPayload, '-_', '+/')), false);
        if (! $payload || ($payload->exp ?? 0) < time() || empty($payload->sid)) return null;
        $session = Session::query()->where('id', $payload->sid)->whereNull('revokedAt')->first();
        if (! $session || now()->gte($session->expiresAt)) return null;
        return User::query()->find($session->userId);
    }

    private function issue(string $userId, string $email, bool $guest, ?string $guestId = null, ?string $sessionToken = null): array
    {
        $sessionToken ??= Str::random(64);
        $sessionId = Str::random(25);
        Session::query()->create([
            'id' => $sessionId,
            'userId' => $userId,
            'tokenHash' => hash('sha256', $sessionToken),
            'expiresAt' => now()->addDays(30),
            'createdAt' => now(),
        ]);
        $accessToken = User::query()->findOrFail($userId)->createToken('veepro-extension')->plainTextToken;
        return ['accessToken' => $accessToken, 'sessionToken' => $sessionToken, 'user' => ['id' => $userId, 'email' => $email, 'isGuest' => $guest, 'guestId' => $guestId]];
    }

    private function setting(string $key, mixed $fallback): mixed
    {
        $value = DB::table('GlobalSetting')->where('key', $key)->value('value');
        if ($value === null) return $fallback;
        $decoded = json_decode((string) $value, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }
}

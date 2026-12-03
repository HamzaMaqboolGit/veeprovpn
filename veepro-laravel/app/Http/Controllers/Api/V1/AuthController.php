<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\VeeproAuthService;
use App\Services\ProxyConnectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Stripe\StripeClient;
use App\Models\User;

class AuthController
{
    public function __construct(
        private readonly VeeproAuthService $auth,
        private readonly ProxyConnectionService $proxyConnections,
    ) {}

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string', 'min:8'], 'name' => ['required', 'string', 'min:1']]);
        $result = $this->auth->register($data['email'], $data['password'], $data['name']);
        DB::table('AuditLog')->insert([
            'id' => (string) Str::uuid(), 'userId' => $result['user']['id'], 'action' => 'REGISTER',
            'entity' => 'AUTH', 'entityId' => $result['user']['id'],
            'metadata' => json_encode(['email' => $result['user']['email']], JSON_UNESCAPED_SLASHES), 'createdAt' => now(),
        ]);
        $this->sendVerification($result['user']['id'], $result['user']['email']);
        return response()->json($result);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        try {
            $result = $this->auth->login($data['email'], $data['password']);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            DB::table('LoginAttempt')->insert([
                'id' => (string) Str::uuid(), 'email' => strtolower(trim($data['email'])),
                'ipAddress' => $request->ip(), 'successful' => false, 'attemptedAt' => now(),
            ]);
            DB::table('AuditLog')->insert([
                'id' => (string) Str::uuid(), 'action' => 'LOGIN_FAILED', 'entity' => 'AUTH',
                'metadata' => json_encode(['email' => strtolower(trim($data['email']))], JSON_UNESCAPED_SLASHES), 'createdAt' => now(),
            ]);
            throw $exception;
        }
        DB::table('LoginAttempt')->insert([
            'id' => (string) Str::uuid(), 'email' => strtolower(trim($data['email'])),
            'ipAddress' => $request->ip(), 'successful' => true, 'attemptedAt' => now(),
        ]);
        DB::table('AuditLog')->insert([
            'id' => (string) Str::uuid(), 'userId' => $result['user']['id'], 'action' => 'LOGIN',
            'entity' => 'AUTH', 'entityId' => $result['user']['id'], 'createdAt' => now(),
        ]);
        return response()->json($result);
    }

    public function guest(Request $request): JsonResponse
    {
        $data = $request->validate(['installationId' => ['required', 'string', 'min:8']]);
        return response()->json($this->auth->guest($data['installationId']));
    }

    public function refresh(Request $request): JsonResponse
    {
        $data = $request->validate(['sessionToken' => ['required', 'string', 'min:32']]);
        return response()->json($this->auth->refresh($data['sessionToken']));
    }

    public function logout(Request $request): JsonResponse
    {
        $data = $request->validate(['sessionToken' => ['required', 'string', 'min:32']]);
        return response()->json($this->auth->logout($data['sessionToken']));
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $user = DB::table('User')->where('email', strtolower($data['email']))->first();

        // Always return the same response so this endpoint cannot enumerate
        // registered accounts. The legacy PasswordResetToken table is used;
        // no Laravel lowercase auth table is created or consulted.
        if ($user) {
            $rawToken = Str::random(64);
            DB::table('PasswordResetToken')->where('userId', $user->id)->whereNull('usedAt')->update(['usedAt' => now()]);
            DB::table('PasswordResetToken')->insert([
                'id' => (string) Str::uuid(),
                'userId' => $user->id,
                'tokenHash' => hash('sha256', $rawToken),
                'expiresAt' => now()->addHour(),
            ]);

            try {
                $this->mailer()->raw("Use this one-time VEEPRO password reset token within one hour:\n\n{$rawToken}", function ($message) use ($user): void {
                    $message->to($user->email)->subject('Reset your VEEPRO password');
                });
            } catch (\Throwable $exception) {
                Log::warning('VEEPRO password reset delivery failed', ['mailer_error' => get_class($exception)]);
            }
        }

        return response()->json(['message' => 'If that email is registered, password reset instructions have been sent.']);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'size:64'],
            'password' => ['required', 'string', 'min:12', 'max:255', 'confirmed'],
        ]);
        $reset = DB::table('PasswordResetToken')->where('tokenHash', hash('sha256', $data['token']))->whereNull('usedAt')->where('expiresAt', '>', now())->first();
        if (! $reset) return response()->json(['message' => 'The password reset token is invalid or expired.'], 422);

        DB::transaction(function () use ($data, $reset): void {
            DB::table('User')->where('id', $reset->userId)->update(['passwordHash' => Hash::make($data['password']), 'updatedAt' => now()]);
            DB::table('PasswordResetToken')->where('id', $reset->id)->update(['usedAt' => now()]);
            DB::table('Session')->where('userId', $reset->userId)->whereNull('revokedAt')->update(['revokedAt' => now()]);
            DB::table('RefreshToken')->where('userId', $reset->userId)->whereNull('revokedAt')->update(['revokedAt' => now()]);
            DB::table('personal_access_tokens')->where('tokenable_type', User::class)->where('tokenable_id', $reset->userId)->delete();
        });

        return response()->json(['ok' => true]);
    }

    public function verifyEmail(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'size:64']]);
        $verification = DB::table('EmailVerificationToken')
            ->where('tokenHash', hash('sha256', $data['token']))
            ->whereNull('usedAt')->where('expiresAt', '>', now())->first();
        if (! $verification) return response()->json(['message' => 'The email verification token is invalid or expired.'], 422);

        DB::transaction(function () use ($verification): void {
            DB::table('User')->where('id', $verification->userId)->update(['emailVerifiedAt' => now(), 'updatedAt' => now()]);
            DB::table('EmailVerificationToken')->where('id', $verification->id)->update(['usedAt' => now()]);
        });

        return response()->json(['ok' => true, 'emailVerified' => true]);
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->emailVerifiedAt) $this->sendVerification($user->id, $user->email);
        return response()->json(['message' => 'If verification is required, a new verification email has been sent.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $subscription = DB::table('Subscription as subscription')
            ->join('Package as package', 'package.id', '=', 'subscription.packageId')
            ->where('subscription.userId', $user->id)->whereIn('subscription.status', ['ACTIVE', 'TRIALING'])
            ->orderByDesc('subscription.createdAt')->first([
                'subscription.status as subscriptionStatus', 'subscription.billingCycle', 'subscription.currentPeriodEnd',
                'package.name as packageName', 'package.slug as packageSlug', 'package.monthlyPrice', 'package.yearlyPrice',
                'package.currency', 'package.bandwidthBytes', 'package.unlimitedBandwidth',
            ]);
        $guest = DB::table('GuestAccount as guest')->leftJoin('Package as package', 'package.id', '=', 'guest.packageId')->where('guest.userId', $user->id)->first([
            'guest.expiresAt as guestExpiresAt', 'guest.status as guestStatus', 'package.name as packageName', 'package.slug as packageSlug',
            'package.monthlyPrice', 'package.yearlyPrice', 'package.currency', 'package.bandwidthBytes', 'package.unlimitedBandwidth',
        ]);
        $used = DB::table('BandwidthUsage')->where('userId', $user->id)->selectRaw('COALESCE(SUM(downloadBytes),0)+COALESCE(SUM(uploadBytes),0) as total')->value('total');
        $package = $subscription ? (object) ['name' => $subscription->packageName, 'slug' => $subscription->packageSlug, 'monthlyPrice' => $subscription->monthlyPrice, 'yearlyPrice' => $subscription->yearlyPrice, 'currency' => $subscription->currency, 'bandwidthBytes' => $subscription->bandwidthBytes, 'unlimitedBandwidth' => $subscription->unlimitedBandwidth] : ($guest ? (object) ['name' => $guest->packageName, 'slug' => $guest->packageSlug, 'monthlyPrice' => $guest->monthlyPrice, 'yearlyPrice' => $guest->yearlyPrice, 'currency' => $guest->currency, 'bandwidthBytes' => $guest->bandwidthBytes, 'unlimitedBandwidth' => $guest->unlimitedBandwidth] : null);
        return response()->json(['id' => $user->id, 'email' => $user->email, 'name' => $user->name, 'phone' => $user->phone, 'emailVerifiedAt' => $user->emailVerifiedAt, 'createdAt' => $user->createdAt, 'usage' => ['usedBytes' => (string) ($used ?? 0)], 'package' => $package]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $rows = DB::table('UserNotification as link')->join('Notification as notification', 'notification.id', '=', 'link.notificationId')->where('link.userId', $request->user()->id)->orderByDesc('notification.createdAt')->limit(50)->get(['notification.id', 'notification.title', 'notification.body', 'notification.scheduledAt', 'notification.createdAt', 'link.readAt']);
        return response()->json($rows);
    }

    public function unreadNotifications(Request $request): JsonResponse
    {
        return response()->json(['count' => DB::table('UserNotification')->where('userId', $request->user()->id)->whereNull('readAt')->count()]);
    }

    public function favorites(Request $request): JsonResponse
    {
        $items = DB::table('FavoriteLocation as favorite')
            ->join('Location as location', 'location.id', '=', 'favorite.locationId')
            ->leftJoin('Country as country', 'country.id', '=', 'location.countryId')
            ->leftJoin('Region as region', 'region.id', '=', 'location.regionId')
            ->where('favorite.userId', $request->user()->id)
            ->orderBy('location.displayOrder')
            ->orderBy('location.name')
            ->get([
                'location.id', 'location.name', 'location.city', 'location.code',
                'location.countryId', 'country.code as countryCode', 'country.name as countryName',
                'location.regionId', 'region.name as regionName', 'location.enabled',
            ]);

        return response()->json($items);
    }

    public function addFavorite(Request $request): JsonResponse
    {
        $data = $request->validate(['locationId' => ['required', 'string', 'exists:Location,id']]);
        $userId = $request->user()->id;
        $location = DB::table('Location')->where('id', $data['locationId'])->where('enabled', true)->first();
        if (! $location) return response()->json(['message' => 'Location is unavailable'], 422);

        DB::table('FavoriteLocation')->insertOrIgnore(['userId' => $userId, 'locationId' => $location->id]);
        return response()->json(['ok' => true, 'locationId' => $location->id], 201);
    }

    public function removeFavorite(Request $request, string $locationId): JsonResponse
    {
        DB::table('FavoriteLocation')->where('userId', $request->user()->id)->where('locationId', $locationId)->delete();
        return response()->json(['ok' => true, 'locationId' => $locationId]);
    }

    public function markNotificationRead(Request $request): JsonResponse
    {
        $data = $request->validate(['notificationId' => ['required', 'string']]);
        DB::table('UserNotification')->where('userId', $request->user()->id)->where('notificationId', $data['notificationId'])->update(['readAt' => now()]);
        return response()->json(['notificationId' => $data['notificationId'], 'read' => true]);
    }

    public function usage(Request $request): JsonResponse
    {
        $days = min(30, max(1, (int) $request->query('period', 7)));
        $since = now()->subDays($days);
        $usage = DB::table('BandwidthUsage')->where('userId', $request->user()->id)->where('periodEnd', '>=', $since)->selectRaw('COALESCE(SUM(downloadBytes),0) as downloadBytes, COALESCE(SUM(uploadBytes),0) as uploadBytes')->first();
        return response()->json(['downloadBytes' => (string) ($usage->downloadBytes ?? 0), 'uploadBytes' => (string) ($usage->uploadBytes ?? 0), 'totalConnections' => DB::table('ProxySession')->where('userId', $request->user()->id)->where('startedAt', '>=', $since)->count(), 'telemetry' => 'recorded']);
    }

    public function connectionStatus(Request $request): JsonResponse
    {
        $session = DB::table('ProxySession as session')
            ->join('ProxyServer as server', 'server.id', '=', 'session.serverId')
            ->leftJoin('Location as location', 'location.id', '=', 'server.locationId')
            ->where('session.userId', $request->user()->id)
            ->whereIn('session.status', ['CONNECTING', 'CONNECTED'])
            ->orderByDesc('session.startedAt')
            ->first([
                'session.id', 'session.status', 'session.startedAt', 'session.endedAt',
                'server.id as serverId', 'server.name as serverName', 'location.id as locationId',
                'location.name as locationName',
            ]);

        return response()->json([
            'connected' => $session?->status === 'CONNECTED',
            'status' => $session?->status ?? 'DISCONNECTED',
            'session' => $session,
        ]);
    }

    public function connect(Request $request): JsonResponse
    {
        $data = $request->validate(['locationId' => ['nullable', 'string', 'exists:Location,id']]);
        $result = $this->proxyConnections->connect($request->user(), $data['locationId'] ?? null);
        $status = (int) ($result['status'] ?? 503);
        unset($result['status']);
        return response()->json($result, $status);
    }

    public function disconnectConnection(Request $request): JsonResponse
    {
        $updated = DB::table('ProxySession')
            ->where('userId', $request->user()->id)
            ->whereIn('status', ['CONNECTING', 'CONNECTED'])
            ->update(['status' => 'DISCONNECTED', 'endedAt' => now()]);

        return response()->json(['ok' => true, 'disconnected' => $updated > 0]);
    }

    public function entitlements(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $packageId = DB::table('Subscription')->where('userId', $userId)->whereIn('status', ['ACTIVE', 'TRIALING'])->orderByDesc('createdAt')->value('packageId') ?? DB::table('GuestAccount')->where('userId', $userId)->value('packageId');
        if (!$packageId) return response()->json(['packageId' => null, 'features' => [], 'limits' => []]);
        $package = DB::table('Package')->where('id', $packageId)->first();
        $features = DB::table('PackageFeature as link')->join('Feature as feature', 'feature.id', '=', 'link.featureId')->where('link.packageId', $packageId)->where('feature.enabled', true)->get(['feature.key', 'feature.name']);
        return response()->json(['packageId' => $packageId, 'packageSlug' => $package?->slug, 'features' => $features, 'limits' => ['bandwidthBytes' => $package?->bandwidthBytes === null ? null : (string) $package->bandwidthBytes, 'unlimitedBandwidth' => (bool) ($package?->unlimitedBandwidth ?? false), 'deviceLimit' => $package?->deviceLimit]]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email'], 'phone' => ['nullable', 'string', 'max:40']]);
        $user = $request->user();
        if (DB::table('User')->where('email', strtolower($data['email']))->where('id', '!=', $user->id)->exists()) return response()->json(['message' => 'Email address already exists'], 422);
        DB::table('User')->where('id', $user->id)->update(['name' => trim($data['name']), 'email' => strtolower($data['email']), 'phone' => $data['phone'] ?? null, 'updatedAt' => now()]);
        return response()->json(DB::table('User')->where('id', $user->id)->first(['id', 'name', 'email', 'phone', 'emailVerifiedAt', 'createdAt']));
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate(['currentPassword' => ['nullable', 'string'], 'newPassword' => ['required', 'string', 'min:12']]);
        $user = $request->user();
        $isGuest = DB::table('GuestAccount')->where('userId', $user->id)->exists();
        if (!$user->passwordHash && !$isGuest) return response()->json(['message' => 'Current password is incorrect'], 422);
        if ($user->passwordHash && !Hash::check((string) ($data['currentPassword'] ?? ''), $user->passwordHash)) return response()->json(['message' => 'Current password is incorrect'], 422);
        DB::table('User')->where('id', $user->id)->update(['passwordHash' => Hash::make($data['newPassword']), 'updatedAt' => now()]);
        DB::table('Session')->where('userId', $user->id)->whereNull('revokedAt')->update(['revokedAt' => now()]);
        return response()->json(['ok' => true]);
    }

    public function sessions(Request $request): JsonResponse { return response()->json(DB::table('Session')->where('userId', $request->user()->id)->whereNull('revokedAt')->where('expiresAt', '>', now())->orderByDesc('createdAt')->get(['id', 'createdAt', 'expiresAt'])); }

    public function revokeSession(Request $request, string $id): JsonResponse { DB::table('Session')->where('id', $id)->where('userId', $request->user()->id)->update(['revokedAt' => now()]); return response()->json(['ok' => true]); }

    public function logoutAll(Request $request): JsonResponse { DB::table('Session')->where('userId', $request->user()->id)->whereNull('revokedAt')->update(['revokedAt' => now()]); $request->user()->tokens()->delete(); return response()->json(['ok' => true]); }

    public function deleteAccount(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        if (DB::table('Subscription')->where('userId', $userId)->whereIn('status', ['ACTIVE', 'TRIALING', 'PAST_DUE'])->exists()) return response()->json(['message' => 'Cancel the active subscription before deleting this account'], 409);
        DB::transaction(function () use ($userId): void {
            foreach (['UserNotification' => 'userId', 'Session' => 'userId', 'RefreshToken' => 'userId', 'EmailVerificationToken' => 'userId', 'PasswordResetToken' => 'userId', 'Device' => 'userId', 'FavoriteLocation' => 'userId', 'UserPreference' => 'userId', 'ProxySession' => 'userId', 'UserRole' => 'userId', 'GuestAccount' => 'userId', 'Subscription' => 'userId'] as $table => $column) DB::table($table)->where($column, $userId)->delete();
            DB::table('personal_access_tokens')->where('tokenable_id', $userId)->delete();
            DB::table('User')->where('id', $userId)->delete();
        });
        return response()->json(['ok' => true]);
    }

    public function invoices(Request $request): JsonResponse { return response()->json(DB::table('Invoice')->where('userId', $request->user()->id)->orderByDesc('issuedAt')->limit(50)->get(['id', 'providerId', 'amount', 'status', 'issuedAt'])->map(fn ($row) => tap($row, fn ($item) => $item->amount = (string) $item->amount))); }

    public function cancelSubscription(Request $request): JsonResponse
    {
        $subscription = DB::table('Subscription')->where('userId', $request->user()->id)->whereIn('status', ['ACTIVE', 'TRIALING'])->orderByDesc('createdAt')->first();
        if (!$subscription || !$subscription->stripeSubscriptionId) return response()->json(['message' => 'No Stripe-linked active subscription found'], 503);
        $secret = config('services.veepro.stripe_secret') ?: config('services.veepro.stripe_test_secret') ?: config('services.veepro.stripe_live_secret'); if (!$secret) return response()->json(['message' => 'Stripe is not configured'], 503);
        try {
            (new StripeClient($secret))->subscriptions->cancel($subscription->stripeSubscriptionId);
        } catch (\Throwable) {
            return response()->json(['message' => 'Stripe rejected the cancellation; subscription unchanged'], 503);
        }
        DB::table('Subscription')->where('id', $subscription->id)->update(['status' => 'CANCELED', 'canceledAt' => now()]);
        return response()->json(['id' => $subscription->id, 'status' => 'CANCELED', 'canceledAt' => now()]);
    }

    public function changeSubscription(Request $request): JsonResponse
    {
        $data = $request->validate(['packageId' => ['nullable', 'string'], 'packageSlug' => ['nullable', 'string'], 'billingCycle' => ['nullable', 'in:monthly,yearly']]);
        $packageKey = trim((string) ($data['packageSlug'] ?? ''));
        $targetQuery = DB::table('Package')->where('active', true);
        if ($packageKey !== '') $targetQuery->where('slug', $packageKey); elseif (!empty($data['packageId'])) $targetQuery->where('id', $data['packageId']); else return response()->json(['message' => 'packageSlug is required'], 422);
        $subscription = DB::table('Subscription')->where('userId', $request->user()->id)->whereIn('status', ['ACTIVE', 'TRIALING'])->orderByDesc('createdAt')->first();
        $target = $targetQuery->first(['id', 'stripeMonthlyPriceId', 'stripeYearlyPriceId']);
        abort_unless($subscription?->stripeSubscriptionId, 503, 'Subscription is not linked to Stripe; subscription unchanged');
        abort_unless($target, 422, 'Package is unavailable');
        $secret = config('services.veepro.stripe_secret') ?: config('services.veepro.stripe_test_secret') ?: config('services.veepro.stripe_live_secret');
        abort_unless($secret, 503, 'Stripe is not configured; subscription unchanged');
        $billingCycle = ($data['billingCycle'] ?? $subscription->billingCycle) === 'yearly' ? 'yearly' : 'monthly';
        $priceId = $billingCycle === 'yearly' ? $target->stripeYearlyPriceId : $target->stripeMonthlyPriceId;
        abort_unless($priceId, 503, 'This package has no Stripe price configured');
        try {
            $remote = (new StripeClient($secret))->subscriptions->retrieve($subscription->stripeSubscriptionId);
            $item = $remote->items->data[0] ?? null;
            abort_unless($item, 503, 'Stripe subscription has no billable item');
            $updated = (new StripeClient($secret))->subscriptions->update($subscription->stripeSubscriptionId, ['items' => [['id' => $item->id, 'price' => $priceId]], 'proration_behavior' => 'create_prorations']);
        } catch (\Throwable) {
            return response()->json(['message' => 'Stripe rejected the subscription change; subscription unchanged'], 503);
        }
        DB::table('Subscription')->where('id', $subscription->id)->update(['packageId' => $target->id, 'billingCycle' => $billingCycle, 'status' => ($updated->status ?? '') === 'trialing' ? 'TRIALING' : 'ACTIVE', 'canceledAt' => null]);
        return response()->json(DB::table('Subscription')->where('id', $subscription->id)->first(['id', 'packageId', 'status', 'currentPeriodEnd']));
    }

    public function invoiceReceipt(Request $request, string $id): JsonResponse
    {
        $invoice = DB::table('Invoice')->where('id', $id)->where('userId', $request->user()->id)->first();
        abort_unless($invoice, 404);
        return response()->json(['invoice' => $invoice, 'receiptUrl' => $invoice->receiptUrl ?? null]);
    }

    private function sendVerification(string $userId, string $email): void
    {
        $rawToken = Str::random(64);
        DB::table('EmailVerificationToken')->where('userId', $userId)->whereNull('usedAt')->update(['usedAt' => now()]);
        DB::table('EmailVerificationToken')->insert([
            'id' => (string) Str::uuid(), 'userId' => $userId,
            'tokenHash' => hash('sha256', $rawToken), 'expiresAt' => now()->addDay(),
        ]);
        try {
            $this->mailer()->raw("Use this one-time VEEPRO email verification token within 24 hours:\n\n{$rawToken}", function ($message) use ($email): void {
                $message->to($email)->subject('Verify your VEEPRO email address');
            });
        } catch (\Throwable $exception) {
            Log::warning('VEEPRO email verification delivery failed', ['mailer_error' => get_class($exception)]);
        }
    }

    private function mailer()
    {
        $settings = [];
        $bareKeys = ['smtpHost', 'smtpPort', 'smtpUsername', 'smtpPassword', 'smtpEncryption', 'smtpSenderEmail', 'smtpSenderName', 'connectionTimeout'];
        $rows = DB::table('GlobalSetting')->where(function ($query) use ($bareKeys): void {
            $query->where('key', 'like', 'Email & SMTP.%')->orWhereIn('key', $bareKeys);
        })->orderByRaw("CASE WHEN `key` LIKE 'Email & SMTP.%' THEN 0 ELSE 1 END")->get(['key', 'value']);
        foreach ($rows as $row) {
            $rawKey = (string) $row->key;
            $key = str_starts_with($rawKey, 'Email & SMTP.') ? substr($rawKey, strlen('Email & SMTP.')) : $rawKey;
            if (array_key_exists($key, $settings)) continue;
            $decoded = json_decode((string) $row->value, true);
            $settings[$key] = json_last_error() === JSON_ERROR_NONE ? $decoded : $row->value;
        }
        $encryption = strtolower((string) ($settings['smtpEncryption'] ?? config('mail.mailers.smtp.scheme', 'tls')));
        return Mail::build(['transport' => 'smtp', 'scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp', 'host' => (string) ($settings['smtpHost'] ?? config('mail.mailers.smtp.host', '127.0.0.1')), 'port' => (int) ($settings['smtpPort'] ?? config('mail.mailers.smtp.port', 587)), 'username' => $settings['smtpUsername'] ?? config('mail.mailers.smtp.username'), 'password' => $this->decryptMailCredential((string) ($settings['smtpPassword'] ?? config('mail.mailers.smtp.password', ''))), 'timeout' => (int) ($settings['connectionTimeout'] ?? 10000) / 1000]);
    }

    private function decryptMailCredential(string $value): string
    {
        if ($value === '') return '';
        $secret = (string) config('services.veepro.proxy_credentials_key');
        $parts = explode('.', $value);
        if ($secret === '' || count($parts) !== 3) return $value;
        [$iv, $tag, $ciphertext] = array_map('base64_decode', $parts);
        $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', hash('sha256', $secret, true), OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? '' : $plain;
    }
}

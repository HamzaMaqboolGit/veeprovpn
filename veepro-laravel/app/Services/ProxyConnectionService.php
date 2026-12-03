<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProxyConnectionService
{
    public function connect(User $user, ?string $locationId = null): array
    {
        $packageId = DB::table('Subscription')->where('userId', $user->id)
            ->whereIn('status', ['ACTIVE', 'TRIALING'])
            ->orderByDesc('createdAt')->value('packageId')
            ?? DB::table('GuestAccount')->where('userId', $user->id)->value('packageId');

        if (! $packageId) {
            return ['ok' => false, 'status' => 403, 'message' => 'An active subscription or guest entitlement is required to connect.'];
        }

        $query = DB::table('ProxyServer as server')
            ->join('Location as location', 'location.id', '=', 'server.locationId')
            ->where('server.enabled', true)
            ->where('server.maintenance', false)
            ->where('location.enabled', true)
            ->when($locationId, fn ($builder) => $builder->where('server.locationId', $locationId))
            ->orderBy('server.id')
            ->select([
                'server.id', 'server.identifier', 'server.hostname', 'server.ipAddress',
                'server.port', 'server.protocol', 'server.username', 'server.passwordEncrypted',
                'server.locationId', 'location.name as locationName',
            ]);

        // A package-specific server allow-list is authoritative when one exists.
        if ($packageId && DB::table('PackageServer')->where('packageId', $packageId)->exists()) {
            $query->whereExists(fn ($subquery) => $subquery
                ->from('PackageServer as packageServer')
                ->whereColumn('packageServer.serverId', 'server.id')
                ->where('packageServer.packageId', $packageId));
        }

        $server = $query->first();
        if (! $server) {
            return ['ok' => false, 'status' => 422, 'message' => 'No eligible proxy server is available for this account.'];
        }

        $host = trim((string) ($server->hostname ?: $server->ipAddress));
        $port = (int) $server->port;
        $protocol = strtolower(trim((string) $server->protocol));
        if ($host === '' || $port < 1 || $port > 65535 || ! in_array($protocol, ['http', 'https', 'socks4', 'socks5'], true)) {
            return ['ok' => false, 'status' => 503, 'message' => 'The selected proxy server has an invalid connection configuration.'];
        }

        $errno = 0;
        $error = '';
        $socket = @fsockopen($host, $port, $errno, $error, 2.0);
        if (! is_resource($socket)) {
            return ['ok' => false, 'status' => 503, 'message' => 'The selected proxy server is unreachable.'];
        }
        fclose($socket);

        $password = $this->decryptCredential((string) ($server->passwordEncrypted ?? ''));
        $sessionId = (string) Str::random(25);
        DB::transaction(function () use ($user, $server, $sessionId): void {
            DB::table('ProxySession')->where('userId', $user->id)
                ->whereIn('status', ['CONNECTING', 'CONNECTED'])
                ->update(['status' => 'DISCONNECTED', 'endedAt' => now()]);
            DB::table('ProxySession')->insert([
                'id' => $sessionId,
                'userId' => $user->id,
                'serverId' => $server->id,
                'status' => 'CONNECTING',
                'startedAt' => now(),
            ]);
        });

        return [
            'ok' => true,
            'status' => 200,
            'session' => ['id' => $sessionId, 'status' => 'CONNECTING', 'serverId' => $server->id, 'locationId' => $server->locationId],
            'proxy' => [
                'scheme' => $protocol,
                'host' => $host,
                'port' => $port,
                'username' => $server->username,
                'password' => $password,
            ],
        ];
    }

    private function decryptCredential(string $value): ?string
    {
        if ($value === '') return null;
        $secret = (string) config('services.veepro.proxy_credentials_key');
        if ($secret === '') return null;
        $parts = explode('.', $value);
        if (count($parts) !== 3) return null;
        [$ivText, $tagText, $cipherText] = $parts;
        $iv = base64_decode($ivText, true);
        $tag = base64_decode($tagText, true);
        $cipherText = base64_decode($cipherText, true);
        if ($iv === false || $tag === false || $cipherText === false) return null;
        $plain = openssl_decrypt($cipherText, 'aes-256-gcm', hash('sha256', $secret, true), OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? null : $plain;
    }
}

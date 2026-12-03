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

        $password = $this->decryptCredential((string) ($server->passwordEncrypted ?? ''));
        $verification = $this->verifyProxy($host, $port, $protocol, (string) ($server->username ?? ''), $password);
        if (! $verification['ok']) {
            return ['ok' => false, 'status' => 503, 'message' => 'The selected proxy server could not be authenticated or reached.'];
        }

        $sessionId = (string) Str::random(25);
        DB::transaction(function () use ($user, $server, $sessionId): void {
            DB::table('ProxySession')->where('userId', $user->id)
                ->whereIn('status', ['CONNECTING', 'CONNECTED'])
                ->update(['status' => 'DISCONNECTED', 'endedAt' => now()]);
            DB::table('ProxySession')->insert([
                'id' => $sessionId,
                'userId' => $user->id,
                'serverId' => $server->id,
                'status' => 'CONNECTED',
                'startedAt' => now(),
            ]);
        });

        return [
            'ok' => true,
            'status' => 200,
            'session' => ['id' => $sessionId, 'status' => 'CONNECTED', 'serverId' => $server->id, 'locationId' => $server->locationId],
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

    /**
     * Perform a short, real proxy handshake without sending application data.
     * This verifies provider reachability and credentials before a session is
     * exposed to the extension. No target response or credential is logged.
     */
    private function verifyProxy(string $host, int $port, string $protocol, string $username, ?string $password): array
    {
        $errno = 0;
        $error = '';
        $transport = $protocol === 'https' ? 'tls://' : '';
        $context = stream_context_create($protocol === 'https' ? ['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'peer_name' => $host,
        ]] : []);
        $socket = @stream_socket_client($transport.$host.':'.$port, $errno, $error, 3.0, STREAM_CLIENT_CONNECT, $context);
        if (! is_resource($socket)) return ['ok' => false, 'reason' => 'unreachable'];
        stream_set_timeout($socket, 3);

        try {
            return match ($protocol) {
                'http', 'https' => $this->verifyHttpProxy($socket, $host, $username, $password),
                'socks5' => $this->verifySocks5Proxy($socket, 'example.com', 443, $username, $password),
                'socks4' => $this->verifySocks4Proxy($socket, 'example.com', 443, $username),
                default => ['ok' => false, 'reason' => 'unsupported'],
            };
        } finally {
            fclose($socket);
        }
    }

    private function verifyHttpProxy($socket, string $proxyHost, string $username, ?string $password): array
    {
        $headers = "CONNECT example.com:443 HTTP/1.1\r\nHost: example.com:443\r\nProxy-Connection: close\r\n";
        if ($username !== '' && $password !== null) $headers .= 'Proxy-Authorization: Basic '.base64_encode($username.':'.$password)."\r\n";
        fwrite($socket, $headers."\r\n");
        $response = '';
        while (! str_contains($response, "\r\n\r\n") && strlen($response) < 16384 && ! feof($socket)) {
            $chunk = fread($socket, 1024);
            if ($chunk === false || $chunk === '') break;
            $response .= $chunk;
        }
        return preg_match('/^HTTP\/\d(?:\.\d)?\s+200(?:\s|$)/i', $response) === 1 ? ['ok' => true] : ['ok' => false, 'reason' => 'http_status'];
    }

    private function verifySocks5Proxy($socket, string $targetHost, int $targetPort, string $username, ?string $password): array
    {
        $methods = $username !== '' && $password !== null ? "\x00\x02" : "\x00";
        fwrite($socket, "\x05".chr(strlen($methods)).$methods);
        $choice = fread($socket, 2);
        if (! is_string($choice) || strlen($choice) !== 2 || ord($choice[0]) !== 5) return ['ok' => false, 'reason' => 'socks5_greeting'];
        $method = ord($choice[1]);
        if ($method === 2) {
            if ($username === '' || $password === null || strlen($username) > 255 || strlen($password) > 255) return ['ok' => false, 'reason' => 'socks5_credentials'];
            fwrite($socket, "\x01".chr(strlen($username)).$username.chr(strlen($password)).$password);
            $auth = fread($socket, 2);
            if (! is_string($auth) || strlen($auth) !== 2 || ord($auth[1]) !== 0) return ['ok' => false, 'reason' => 'socks5_auth'];
        } elseif ($method !== 0) return ['ok' => false, 'reason' => 'socks5_method'];
        fwrite($socket, "\x05\x01\x00\x03".chr(strlen($targetHost)).$targetHost.pack('n', $targetPort));
        $head = fread($socket, 4);
        if (! is_string($head) || strlen($head) !== 4 || ord($head[1]) !== 0) return ['ok' => false, 'reason' => 'socks5_connect'];
        $length = match (ord($head[3])) { 1 => 4, 4 => 16, 3 => ord(fread($socket, 1)), default => 0 };
        if ($length <= 0) return ['ok' => false, 'reason' => 'socks5_address'];
        fread($socket, $length + 2);
        return ['ok' => true];
    }

    private function verifySocks4Proxy($socket, string $targetHost, int $targetPort, string $username): array
    {
        $ip = gethostbyname($targetHost);
        if ($ip === $targetHost) return ['ok' => false, 'reason' => 'target_resolution'];
        fwrite($socket, "\x04\x01".pack('n', $targetPort).inet_pton($ip).$username."\x00");
        $response = fread($socket, 8);
        return is_string($response) && strlen($response) === 8 && ord($response[1]) === 90 ? ['ok' => true] : ['ok' => false, 'reason' => 'socks4_connect'];
    }
}

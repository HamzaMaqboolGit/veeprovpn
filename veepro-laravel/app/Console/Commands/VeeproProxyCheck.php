<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class VeeproProxyCheck extends Command
{
    protected $signature = 'veepro:proxy-check {--json : Return machine-readable output} {--all : Include disabled and maintenance servers} {--timeout=2 : TCP timeout in seconds}';
    protected $description = 'Probe configured VEEPRO proxy endpoints without exposing credentials.';

    public function handle(): int
    {
        $timeout = max(1, min(10, (int) $this->option('timeout')));
        $results = [];
        try {
            $query = DB::table('ProxyServer')->select(['id', 'identifier', 'hostname', 'ipAddress', 'port', 'protocol', 'enabled', 'maintenance']);
            if (! $this->option('all')) $query->where('enabled', true)->where('maintenance', false);
            $servers = $query->orderBy('identifier')->get();
        } catch (\Throwable $exception) {
            $payload = ['status' => 'unavailable', 'dependency' => 'database', 'error' => $this->safeError($exception->getMessage())];
            $this->option('json') ? $this->line(json_encode($payload, JSON_UNESCAPED_SLASHES)) : $this->error('Database unavailable: '.$payload['error']);
            return self::FAILURE;
        }

        foreach ($servers as $server) {
            $host = trim((string) ($server->hostname ?: $server->ipAddress));
            $port = (int) $server->port;
            $started = microtime(true);
            $errno = 0;
            $error = '';
            $socket = $host !== '' && $port > 0 && $port <= 65535
                ? @fsockopen($host, $port, $errno, $error, $timeout)
                : false;
            $reachable = is_resource($socket);
            if ($reachable) fclose($socket);
            $results[] = [
                'id' => $server->id,
                'identifier' => $server->identifier,
                'host' => $host,
                'port' => $port,
                'protocol' => strtolower((string) $server->protocol),
                'enabled' => (bool) $server->enabled,
                'maintenance' => (bool) $server->maintenance,
                'reachable' => $reachable,
                'latencyMs' => $reachable ? (int) round((microtime(true) - $started) * 1000) : null,
                'errorCode' => $errno ?: null,
                'error' => $reachable ? null : $this->safeError($error),
            ];
        }

        if ($this->option('json')) {
            $this->line(json_encode(['servers' => $results, 'checked' => count($results), 'reachable' => count(array_filter($results, fn (array $result): bool => $result['reachable']))], JSON_UNESCAPED_SLASHES));
        } else {
            $this->table(['Identifier', 'Host', 'Port', 'Protocol', 'Reachable', 'Latency'], array_map(fn (array $result): array => [$result['identifier'], $result['host'], $result['port'], $result['protocol'], $result['reachable'] ? 'yes' : 'no', $result['latencyMs'] === null ? '—' : $result['latencyMs'].' ms'], $results));
        }

        return $results !== [] && count(array_filter($results, fn (array $result): bool => ! $result['reachable'])) === 0 ? self::SUCCESS : ($results === [] ? self::SUCCESS : self::FAILURE);
    }

    private function safeError(string $error): ?string
    {
        $error = trim(preg_replace('/\s+/', ' ', $error) ?: '');
        return $error === '' ? null : substr($error, 0, 160);
    }
}

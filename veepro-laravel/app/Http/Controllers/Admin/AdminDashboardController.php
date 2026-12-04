<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController
{
    public function __invoke(Request $request)
    {
        $read = static function (callable $query, mixed $fallback = null): mixed {
            try {
                return $query();
            } catch (\Throwable) {
                return $fallback;
            }
        };

        $range = (string) $request->query('range', '30d');
        $now = now();
        $start = match ($range) {
            'today' => $now->copy()->startOfDay(),
            '7d' => $now->copy()->subDays(7),
            '30d' => $now->copy()->subDays(30),
            'year' => $now->copy()->subYear(),
            default => $now->copy()->startOfYear()->subYears(10),
        };
        if ($range === 'custom' && $request->filled('from')) {
            try { $start = now()->parse((string) $request->query('from'))->startOfDay(); } catch (\Throwable) { /* keep safe default */ }
        }
        $end = $now->copy();
        if ($range === 'custom' && $request->filled('to')) {
            try { $end = now()->parse((string) $request->query('to'))->endOfDay(); } catch (\Throwable) { /* keep current time */ }
        }

        $users = $read(fn () => DB::table('User')->count());
        $guestUsers = $read(fn () => DB::table('GuestAccount')->distinct('userId')->count('userId'));
        $activeSubscriptions = $read(fn () => DB::table('Subscription')->where('status', 'ACTIVE')->count());
        $premiumUsers = $read(fn () => DB::table('Subscription')->whereIn('status', ['ACTIVE', 'TRIALING'])->distinct('userId')->count('userId'));
        $payments = $read(fn () => DB::table('Payment')->where('status', 'succeeded')->whereBetween('createdAt', [$start, $end])->sum('amount'));
        $bandwidth = $read(fn () => DB::table('BandwidthUsage')->whereBetween('periodStart', [$start, $end])->selectRaw('COALESCE(SUM(downloadBytes),0) as download, COALESCE(SUM(uploadBytes),0) as upload')->first());
        $dailyRevenue = $read(fn () => DB::table('Payment')->where('status', 'succeeded')->whereBetween('createdAt', [$start, $end])->selectRaw('DATE(createdAt) as day, SUM(amount) as amount')->groupByRaw('DATE(createdAt)')->orderBy('day')->get(), collect());
        $dailyUsers = $read(fn () => DB::table('User')->whereBetween('createdAt', [$start, $end])->selectRaw('DATE(createdAt) as day, COUNT(*) as count')->groupByRaw('DATE(createdAt)')->orderBy('day')->get(), collect());
        $dailyBandwidth = $read(fn () => DB::table('BandwidthUsage')->whereBetween('periodStart', [$start, $end])->selectRaw('DATE(periodStart) as day, SUM(downloadBytes) as download, SUM(uploadBytes) as upload')->groupByRaw('DATE(periodStart)')->orderBy('day')->get(), collect());
        $network = $read(function () {
            $total = DB::table('ProxyServer')->count();
            $maintenance = DB::table('ProxyServer')->where('maintenance', true)->count();
            $online = DB::table('ServerHealth as health')->join('ProxyServer as server', 'server.id', '=', 'health.serverId')->where('health.status', 'ONLINE')->whereRaw('health.checkedAt = (SELECT MAX(h2.checkedAt) FROM ServerHealth h2 WHERE h2.serverId = health.serverId)')->count();
            $capacity = DB::table('ProxyServer')->where('enabled', true)->where('maintenance', false)->sum('capacity');
            $latency = DB::table('ServerHealth')->whereNotNull('latencyMs')->avg('latencyMs');
            return compact('total', 'maintenance', 'online', 'capacity', 'latency');
        }, ['total' => 0, 'maintenance' => 0, 'online' => 0, 'capacity' => 0, 'latency' => null]);
        $distribution = ['registered' => $read(fn () => DB::table('User')->count(), 0), 'guests' => $guestUsers];
        $topLocations = $read(fn () => DB::table('ProxySession as session')->join('ProxyServer as server', 'server.id', '=', 'session.serverId')->join('Location as location', 'location.id', '=', 'server.locationId')->whereBetween('session.startedAt', [$start, $end])->select('location.name')->selectRaw('COUNT(*) as connections')->groupBy('location.id', 'location.name')->orderByDesc('connections')->limit(6)->get(), collect());
        $transactions = $read(fn () => DB::table('Payment as payment')->leftJoin('User as user', 'user.id', '=', 'payment.userId')->select('payment.id', 'payment.amount', 'payment.currency', 'payment.status', 'payment.createdAt', 'user.name', 'user.email')->orderByDesc('payment.createdAt')->limit(6)->get(), collect());
        $recentUsers = $read(fn () => DB::table('User')->select('id', 'name', 'email', 'createdAt')->orderByDesc('createdAt')->limit(6)->get(), collect());
        $activity = $read(fn () => DB::table('AuditLog as log')->leftJoin('User as user', 'user.id', '=', 'log.userId')->select('log.action', 'log.entity', 'log.createdAt', 'user.email')->orderByDesc('log.createdAt')->limit(8)->get(), collect());

        return view('admin.dashboard', [
            'stats' => [
                'users' => $users,
                'registeredUsers' => is_int($users) && is_int($guestUsers) ? max(0, $users - $guestUsers) : null,
                'guestUsers' => $guestUsers,
                'premiumUsers' => $premiumUsers,
                'activeSubscriptions' => $activeSubscriptions,
                'activeSessions' => $read(fn () => DB::table('ProxySession')->where('status', 'CONNECTED')->count()),
                'serversTotal' => $read(fn () => DB::table('ProxyServer')->count()),
                'serversAvailable' => $read(fn () => DB::table('ProxyServer')->where('enabled', true)->where('maintenance', false)->count()),
                'revenue' => $payments === null ? null : number_format((float) $payments, 2, '.', ''),
                'downloadBytes' => $bandwidth?->download ?? null,
                'uploadBytes' => $bandwidth?->upload ?? null,
                'openTickets' => $read(fn () => DB::table('SupportTicket')->whereIn('status', ['OPEN', 'IN_PROGRESS'])->count()),
                'range' => $range,
                'from' => $start->toDateString(),
                'to' => $end->toDateString(),
                'network' => $network,
                'distribution' => $distribution,
            ],
            'dailyRevenue' => $dailyRevenue, 'dailyUsers' => $dailyUsers, 'dailyBandwidth' => $dailyBandwidth,
            'topLocations' => $topLocations, 'transactions' => $transactions, 'recentUsers' => $recentUsers, 'activity' => $activity,
        ]);
    }
}

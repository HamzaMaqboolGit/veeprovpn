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
            ],
        ]);
    }
}

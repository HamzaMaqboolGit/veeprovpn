<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Facades\DB;

class AdminDashboardController
{
    public function __invoke()
    {
        $read = static function (callable $query, mixed $fallback = null): mixed {
            try {
                return $query();
            } catch (\Throwable) {
                return $fallback;
            }
        };

        $users = $read(fn () => DB::table('User')->count());
        $guestUsers = $read(fn () => DB::table('GuestAccount')->distinct('userId')->count('userId'));
        $activeSubscriptions = $read(fn () => DB::table('Subscription')->where('status', 'ACTIVE')->count());
        $premiumUsers = $read(fn () => DB::table('Subscription')->whereIn('status', ['ACTIVE', 'TRIALING'])->distinct('userId')->count('userId'));
        $payments = $read(fn () => DB::table('Payment')->where('status', 'succeeded')->sum('amount'));
        $bandwidth = $read(fn () => DB::table('BandwidthUsage')->selectRaw('COALESCE(SUM(downloadBytes),0) as download, COALESCE(SUM(uploadBytes),0) as upload')->first());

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
            ],
        ]);
    }
}

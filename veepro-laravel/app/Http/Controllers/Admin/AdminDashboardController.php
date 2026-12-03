<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Facades\DB;

class AdminDashboardController
{
    public function __invoke()
    {
        $counts = [];
        foreach (['User', 'Subscription', 'Payment', 'ProxyServer', 'SupportTicket'] as $table) {
            try {
                $counts[$table] = DB::table($table)->count();
            } catch (\Throwable) {
                $counts[$table] = null;
            }
        }

        return view('admin.dashboard', ['counts' => $counts]);
    }
}

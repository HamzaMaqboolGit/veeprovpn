<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminModuleController
{
    private const MODULES = [
        'users' => ['title' => 'Users', 'table' => 'User'], 'locations' => ['title' => 'Locations', 'table' => 'Location'], 'proxy-servers' => ['title' => 'Proxy Servers', 'table' => 'ProxyServer'], 'packages' => ['title' => 'Packages', 'table' => 'Package'], 'feature-manager' => ['title' => 'Feature Manager', 'table' => 'Feature'], 'payments' => ['title' => 'Payments', 'table' => 'Payment'], 'subscriptions' => ['title' => 'Subscriptions', 'table' => 'Subscription'], 'usage-analytics' => ['title' => 'Usage & Analytics', 'table' => 'BandwidthUsage'], 'notifications' => ['title' => 'Notifications', 'table' => 'Notification'], 'support-tickets' => ['title' => 'Support Tickets', 'table' => 'SupportTicket'], 'email-templates' => ['title' => 'Email Templates', 'table' => 'EmailTemplate'], 'admin-users' => ['title' => 'Admin Users', 'table' => 'User'], 'roles-permissions' => ['title' => 'Roles & Permissions', 'table' => 'Role'], 'audit-logs' => ['title' => 'Audit Logs', 'table' => 'AuditLog'], 'offers-campaigns' => ['title' => 'Offers & Campaigns', 'table' => 'Campaign'], 'coupon-codes' => ['title' => 'Coupon Codes', 'table' => 'Coupon'], 'user-feedback' => ['title' => 'User Feedback', 'table' => 'Feedback'], 'integrations' => ['title' => 'Integrations', 'table' => 'GlobalSetting'], 'general-settings' => ['title' => 'General Settings', 'table' => 'GlobalSetting'], 'appearance' => ['title' => 'Appearance', 'table' => 'AppearanceSetting'], 'vpn-settings' => ['title' => 'VPN Settings', 'table' => 'GlobalSetting'], 'email-smtp' => ['title' => 'Email & SMTP', 'table' => 'GlobalSetting'], 'system-health' => ['title' => 'System Health', 'table' => 'GlobalSetting'], 'database-infrastructure' => ['title' => 'Database & Infrastructure', 'table' => 'GlobalSetting'], 'backups-restore' => ['title' => 'Backups & Restore', 'table' => 'GlobalSetting'],
    ];

    public function show(Request $request, string $module)
    {
        abort_unless(isset(self::MODULES[$module]), 404);
        $definition = self::MODULES[$module];
        $search = trim((string) $request->query('search', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 50;
        $rows = collect();
        $total = null;
        $columns = [];

        try {
            $query = DB::table($definition['table']);
            if ($search !== '') {
                $columns = DB::getSchemaBuilder()->getColumnListing($definition['table']);
                $query->where(function ($builder) use ($columns, $search): void {
                    foreach (array_slice($columns, 0, 12) as $column) {
                        $builder->orWhere($column, 'like', '%'.$search.'%');
                    }
                });
            }
            $total = $query->count();
            $rows = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();
            if ($columns === []) $columns = DB::getSchemaBuilder()->getColumnListing($definition['table']);
        } catch (\Throwable) {
            $rows = collect();
        }

        return view('admin.module', compact('module', 'search', 'page', 'perPage', 'total', 'columns', 'rows') + [
            'title' => $definition['title'],
            'table' => $definition['table'],
        ]);
    }
}

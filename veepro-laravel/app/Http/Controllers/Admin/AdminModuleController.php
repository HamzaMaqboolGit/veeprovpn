<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Facades\DB;

class AdminModuleController
{
    private const MODULES = [
        'users' => ['title' => 'Users', 'table' => 'User'], 'locations' => ['title' => 'Locations', 'table' => 'Location'], 'proxy-servers' => ['title' => 'Proxy Servers', 'table' => 'ProxyServer'], 'packages' => ['title' => 'Packages', 'table' => 'Package'], 'feature-manager' => ['title' => 'Feature Manager', 'table' => 'Feature'], 'payments' => ['title' => 'Payments', 'table' => 'Payment'], 'subscriptions' => ['title' => 'Subscriptions', 'table' => 'Subscription'], 'usage-analytics' => ['title' => 'Usage & Analytics', 'table' => 'BandwidthUsage'], 'notifications' => ['title' => 'Notifications', 'table' => 'Notification'], 'support-tickets' => ['title' => 'Support Tickets', 'table' => 'SupportTicket'], 'email-templates' => ['title' => 'Email Templates', 'table' => 'EmailTemplate'], 'admin-users' => ['title' => 'Admin Users', 'table' => 'User'], 'roles-permissions' => ['title' => 'Roles & Permissions', 'table' => 'Role'], 'audit-logs' => ['title' => 'Audit Logs', 'table' => 'AuditLog'], 'offers-campaigns' => ['title' => 'Offers & Campaigns', 'table' => 'Campaign'], 'coupon-codes' => ['title' => 'Coupon Codes', 'table' => 'Coupon'], 'user-feedback' => ['title' => 'User Feedback', 'table' => 'Feedback'], 'integrations' => ['title' => 'Integrations', 'table' => 'GlobalSetting'], 'general-settings' => ['title' => 'General Settings', 'table' => 'GlobalSetting'], 'appearance' => ['title' => 'Appearance', 'table' => 'AppearanceSetting'], 'vpn-settings' => ['title' => 'VPN Settings', 'table' => 'GlobalSetting'], 'email-smtp' => ['title' => 'Email & SMTP', 'table' => 'GlobalSetting'], 'system-health' => ['title' => 'System Health', 'table' => 'GlobalSetting'], 'database-infrastructure' => ['title' => 'Database & Infrastructure', 'table' => 'GlobalSetting'], 'backups-restore' => ['title' => 'Backups & Restore', 'table' => 'GlobalSetting'],
    ];

    public function show(string $module)
    {
        abort_unless(isset(self::MODULES[$module]), 404);
        $definition = self::MODULES[$module]; $rows = [];
        try { $rows = DB::table($definition['table'])->limit(200)->get(); } catch (\Throwable) { $rows = collect(); }
        return view('admin.module', ['module' => $module, 'title' => $definition['title'], 'table' => $definition['table'], 'rows' => $rows]);
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VeeproSystemSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $adminId = (string) (DB::table('Role')->where('name', 'ADMIN')->value('id') ?: Str::random(25));
        $superAdminId = (string) (DB::table('Role')->where('name', 'SUPER_ADMIN')->value('id') ?: Str::random(25));
        foreach ([['id' => $adminId, 'name' => 'ADMIN'], ['id' => $superAdminId, 'name' => 'SUPER_ADMIN']] as $role) {
            if (! DB::table('Role')->where('name', $role['name'])->exists()) DB::table('Role')->insert($role);
        }
        $permissions = ['admin.manage', 'dashboard.read', 'users.read', 'users.write', 'locations.read', 'locations.write', 'servers.read', 'servers.write', 'packages.read', 'packages.write', 'features.read', 'features.write', 'notifications.read', 'notifications.write', 'subscriptions.read', 'usage.read', 'support.read', 'support.write', 'email_templates.read', 'email_templates.write', 'settings.read', 'settings.write', 'audit-logs.read', 'admin_users.read', 'admin_users.write', 'roles.read', 'roles.write', 'permissions.read', 'infrastructure.read', 'health.read', 'backups.read', 'backups.write'];
        foreach ($permissions as $name) {
            $permissionId = (string) (DB::table('Permission')->where('name', $name)->value('id') ?: Str::random(25));
            if (! DB::table('Permission')->where('name', $name)->exists()) DB::table('Permission')->insert(['id' => $permissionId, 'name' => $name]);
            $permissionId = (string) DB::table('Permission')->where('name', $name)->value('id');
            foreach ([$adminId, $superAdminId] as $roleId) {
                DB::table('RolePermission')->insertOrIgnore(['roleId' => $roleId, 'permissionId' => $permissionId]);
            }
        }
        foreach (['applicationName' => 'VEEPRO VPN', 'maintenanceMode' => false, 'minimumSupportedVersion' => '0.1.0', 'guestAccessEnabled' => true, 'guestPackageSlug' => 'free', 'guestSessionDurationDays' => 30, 'guestBandwidthGb' => 1] as $key => $value) {
            if (! DB::table('GlobalSetting')->where('key', $key)->exists()) DB::table('GlobalSetting')->insert(['key' => $key, 'value' => json_encode($value), 'updatedAt' => $now]);
        }
        foreach ([
            ['name' => 'VEEPRO Free', 'slug' => 'free', 'description' => 'Free locations only', 'monthlyPrice' => 0, 'yearlyPrice' => 0, 'bandwidthBytes' => 2147483648, 'deviceLimit' => 1, 'displayOrder' => 0],
            ['name' => 'VEEPRO Plus', 'slug' => 'plus', 'description' => 'Premium locations', 'monthlyPrice' => 4.99, 'yearlyPrice' => 29.99, 'unlimitedBandwidth' => true, 'deviceLimit' => 3, 'popular' => true, 'displayOrder' => 1],
            ['name' => 'VEEPRO Max', 'slug' => 'max', 'description' => 'All eligible locations and priority support', 'monthlyPrice' => 8.99, 'yearlyPrice' => 59.99, 'unlimitedBandwidth' => true, 'deviceLimit' => 10, 'active' => false, 'displayOrder' => 2],
        ] as $package) {
            $package['id'] = (string) (DB::table('Package')->where('slug', $package['slug'])->value('id') ?: Str::random(25));
            $package['currency'] ??= 'USD'; $package['unlimitedBandwidth'] ??= false; $package['active'] ??= true; $package['popular'] ??= false;
            if (! DB::table('Package')->where('slug', $package['slug'])->exists()) DB::table('Package')->insert($package);
        }
        $freePackageId = DB::table('Package')->where('slug', 'free')->value('id');
        if ($freePackageId && ! DB::table('GlobalSetting')->where('key', 'defaultFreePackageId')->exists()) DB::table('GlobalSetting')->insert(['key' => 'defaultFreePackageId', 'value' => json_encode($freePackageId), 'updatedAt' => $now]);
        $templates = [
            ['Welcome email', 'Welcome to {{application_name}}', 'account', 'WELCOME'], ['Email verification', 'Verify your email address', 'security', 'EMAIL_VERIFICATION'], ['Password reset', 'Reset your password', 'security', 'PASSWORD_RESET'], ['Password changed', 'Your password was changed', 'security', 'PASSWORD_CHANGED'], ['Subscription activated', 'Your subscription is active', 'billing', 'SUBSCRIPTION_ACTIVATED'], ['Payment successful', 'Payment received', 'billing', 'PAYMENT_SUCCESSFUL'], ['Payment failed', 'Action required: payment failed', 'billing', 'PAYMENT_FAILED'], ['Subscription renewal', 'Your subscription renewed', 'billing', 'SUBSCRIPTION_RENEWAL'], ['Subscription expiring', 'Your subscription is expiring', 'billing', 'SUBSCRIPTION_EXPIRING'], ['Subscription cancelled', 'Your subscription was cancelled', 'billing', 'SUBSCRIPTION_CANCELLED'], ['Subscription resumed', 'Your subscription resumed', 'billing', 'SUBSCRIPTION_RESUMED'], ['Package changed', 'Your package was changed', 'billing', 'PACKAGE_CHANGED'], ['Data allowance warning', 'You are running low on data', 'usage', 'DATA_ALLOWANCE_WARNING'], ['Data allowance reached', 'Your data allowance was reached', 'usage', 'DATA_ALLOWANCE_REACHED'], ['Support ticket created', 'We received your support request', 'support', 'SUPPORT_TICKET_CREATED'], ['Support ticket reply', 'New reply to your support ticket', 'support', 'SUPPORT_TICKET_REPLY'], ['Account deleted', 'Your account was deleted', 'security', 'ACCOUNT_DELETED'],
        ];
        foreach ($templates as [$name, $subject, $category, $trigger]) {
            $body = 'Hi {{first_name}},\n\n'.$subject.'.';
            if (! DB::table('EmailTemplate')->where('name', $name)->exists()) DB::table('EmailTemplate')->insert(['id' => (string) Str::random(25), 'name' => $name, 'subject' => $subject, 'category' => $category, 'trigger' => $trigger, 'variables' => json_encode(['first_name', 'application_name', 'support_email', 'package_name', 'payment_amount']), 'htmlContent' => nl2br($body), 'textContent' => $body, 'defaultHtmlContent' => nl2br($body), 'defaultTextContent' => $body, 'defaultSubject' => $subject, 'enabled' => true, 'isSystem' => true, 'updatedAt' => $now, 'createdAt' => $now]);
        }
    }
}

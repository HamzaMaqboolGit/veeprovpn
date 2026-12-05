<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Services\AdminBulkActionService;
use Stripe\StripeClient;
use Symfony\Component\Process\Process;

class AdminModuleController
{
    public function __construct(private readonly AdminBulkActionService $bulkActions) {}

    private const MODULES = [
        'users' => ['title' => 'Users', 'table' => 'User'],
        'admin-users' => ['title' => 'Admin Users', 'table' => 'User'],
        'guest-accounts' => ['title' => 'Guest Accounts', 'table' => 'GuestAccount'],
        'devices' => ['title' => 'Devices', 'table' => 'Device'],
        'locations' => ['title' => 'Locations', 'table' => 'Location'],
        'countries' => ['title' => 'Countries', 'table' => 'Country'],
        'regions' => ['title' => 'Regions', 'table' => 'Region'],
        'proxy-servers' => ['title' => 'Proxy Servers', 'table' => 'ProxyServer'],
        'proxy-sessions' => ['title' => 'Connection Sessions', 'table' => 'ProxySession'],
        'server-health' => ['title' => 'Server Health', 'table' => 'ServerHealth'],
        'packages' => ['title' => 'Packages', 'table' => 'Package'],
        'feature-manager' => ['title' => 'Feature Manager', 'table' => 'Feature'],
        'payments' => ['title' => 'Payments', 'table' => 'Payment'],
        'subscriptions' => ['title' => 'Subscriptions', 'table' => 'Subscription'],
        'invoices' => ['title' => 'Invoices', 'table' => 'Invoice'],
        'refunds' => ['title' => 'Refunds', 'table' => 'Refund'],
        'usage-analytics' => ['title' => 'Usage & Analytics', 'table' => 'UsageRecord'],
        'usage-records' => ['title' => 'Usage Records', 'table' => 'UsageRecord'],
        'bandwidth-usage' => ['title' => 'Bandwidth Usage', 'table' => 'BandwidthUsage'],
        'notifications' => ['title' => 'Notifications', 'table' => 'Notification'],
        'support-tickets' => ['title' => 'Support Tickets', 'table' => 'SupportTicket'],
        'appearance' => ['title' => 'Appearance', 'table' => 'AppearanceSetting'],
        'vpn-settings' => ['title' => 'VPN Settings', 'table' => 'GlobalSetting'],
        'integrations' => ['title' => 'Integrations', 'table' => 'GlobalSetting'],
        'email-smtp' => ['title' => 'Email & SMTP', 'table' => 'GlobalSetting'],
        'email-templates' => ['title' => 'Email Templates', 'table' => 'EmailTemplate'],
        'general-settings' => ['title' => 'General Settings', 'table' => 'GlobalSetting'],
        'database-infrastructure' => ['title' => 'Database & Infrastructure', 'table' => 'ServerHealth'],
        'backups-restore' => ['title' => 'Backups & Restore', 'table' => 'AuditLog'],
        'system-health' => ['title' => 'System Health', 'table' => 'ServerHealth'],
        'roles-permissions' => ['title' => 'Roles & Permissions', 'table' => 'Role'],
        'audit-logs' => ['title' => 'Audit Logs', 'table' => 'AuditLog'],
        'offers-campaigns' => ['title' => 'Offers & Campaigns', 'table' => 'Campaign'],
        'popup-templates' => ['title' => 'Popup Templates', 'table' => 'PopupTemplate'],
        'coupon-codes' => ['title' => 'Coupon Codes', 'table' => 'Coupon'],
        'coupon-redemptions' => ['title' => 'Coupon Redemptions', 'table' => 'CouponRedemption'],
        'user-feedback' => ['title' => 'User Feedback', 'table' => 'Feedback'],
        'campaign-events' => ['title' => 'Campaign Events', 'table' => 'CampaignEvent'],
        'email-delivery-logs' => ['title' => 'Email Delivery Logs', 'table' => 'EmailDeliveryLog'],
        'login-attempts' => ['title' => 'Login Attempts', 'table' => 'LoginAttempt'],
        'stripe-webhook-events' => ['title' => 'Stripe Webhook Events', 'table' => 'StripeWebhookEvent'],
    ];

    /** Only these fields can be written from the Blade admin surface. */
    private const EDITABLE = [
        'users' => ['email', 'name', 'phone', 'password'],
        'admin-users' => ['email', 'name', 'phone', 'password', 'roleId'],
        'locations' => ['name', 'city', 'code', 'countryId', 'regionId', 'enabled', 'displayOrder', 'packageIds', 'serverIds'],
        'countries' => ['code', 'name', 'flag', 'enabled'],
        'regions' => ['name', 'countryId'],
        'proxy-servers' => ['identifier', 'name', 'hostname', 'ipAddress', 'port', 'protocol', 'username', 'password', 'capacity', 'enabled', 'maintenance', 'locationId'],
        'packages' => ['name', 'slug', 'description', 'monthlyPrice', 'yearlyPrice', 'currency', 'stripeProductId', 'stripeMonthlyPriceId', 'stripeYearlyPriceId', 'bandwidthBytes', 'unlimitedBandwidth', 'deviceLimit', 'active', 'popular', 'displayOrder'],
        'feature-manager' => ['key', 'name', 'enabled'],
        'notifications' => ['title', 'body', 'campaignId', 'couponCode', 'ctaLabel', 'targetAudience', 'expiresAt', 'scheduledAt'],
        'popup-templates' => ['name', 'configuration', 'active', 'starterKey'],
        'support-tickets' => ['customerEmail', 'subject', 'category', 'priority', 'status', 'assignedAdminId'],
        'email-templates' => ['name', 'subject', 'category', 'trigger', 'variables', 'htmlContent', 'textContent', 'enabled'],
        'roles-permissions' => ['name'],
        'offers-campaigns' => ['internalName', 'publicTitle', 'subtitle', 'description', 'imageUrl', 'lightBackgroundColor', 'darkBackgroundColor', 'lightTextColor', 'darkTextColor', 'icon', 'ctaLabel', 'packageId', 'couponCode', 'placement', 'trigger', 'audience', 'startsAt', 'endsAt', 'timezone', 'frequency', 'cooldownMinutes', 'dismissible', 'countdownEnabled', 'priority', 'active', 'popupTemplateId', 'bannerEnabled', 'autoPopupEnabled', 'bannerClickAction', 'bannerExternalUrl'],
        'coupon-codes' => ['name', 'code', 'discountType', 'discountValue', 'currency', 'packageIds', 'billingCycles', 'startsAt', 'expiresAt', 'maxRedemptions', 'maxPerCustomer', 'firstTimeOnly', 'duration', 'active'],
        'integrations' => ['key', 'value'],
        'general-settings' => ['key', 'value'],
        'appearance' => ['name', 'tokens', 'published'],
        'vpn-settings' => ['key', 'value'],
        'email-smtp' => ['key', 'value'],
    ];

    public function show(Request $request, string $module)
    {
        abort_unless(isset(self::MODULES[$module]), 404);
        if ($module === 'usage-analytics') {
            return $this->usageAnalytics($request);
        }
        if ($module === 'general-settings') {
            return $this->generalSettings();
        }
        if ($module === 'appearance') {
            return $this->appearanceSettings();
        }
        if ($module === 'email-smtp') {
            return $this->emailSmtpSettings();
        }
        if ($module === 'integrations') {
            return $this->integrationSettings();
        }
        if ($module === 'users') {
            return $this->showUsers($request);
        }
        if ($module === 'admin-users') {
            return $this->showAdministrators($request);
        }
        if ($module === 'roles-permissions') {
            return $this->showRolesPermissions($request);
        }
        $definition = self::MODULES[$module];
        $search = trim((string) $request->query('search', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 50;
        $rows = collect();
        $total = null;
        $columns = [];
        $editing = null;
        $permissions = collect();
        $assignedPermissionIds = [];
        $ticketMessages = collect();
        $diagnostics = null;
        $backups = [];
        $campaignAnalytics = null;
        $countries = collect();
        $regions = collect();
        $packages = collect();
        $locations = collect();
        $servers = collect();
        $sort = (string) $request->query('sort', 'createdAt');
        $direction = strtolower((string) $request->query('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $sortColumn = 'id';

        try {
            $query = $this->moduleQuery($module, $definition['table']);
            $columns = DB::getSchemaBuilder()->getColumnListing($definition['table']);
            if ($module === 'proxy-servers') {
                $preferred = ['name', 'identifier', 'hostname', 'ipAddress', 'port', 'protocol', 'locationId', 'enabled', 'maintenance', 'capacity', 'createdAt'];
                $columns = array_values(array_filter($preferred, fn (string $column): bool => in_array($column, DB::getSchemaBuilder()->getColumnListing('ProxyServer'), true)));
            }
            $sortColumn = in_array($sort, $columns, true) ? $sort : (in_array('createdAt', $columns, true) ? 'createdAt' : ($columns[0] ?? 'id'));
            $query->orderBy($sortColumn, $direction);
            if ($search !== '') {
                $query->where(function ($builder) use ($columns, $search): void {
                    foreach (array_slice($columns, 0, 12) as $column) {
                        $builder->orWhere($column, 'like', '%'.$search.'%');
                    }
                });
            }
            $total = $query->count();
            $rows = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();
            if ($request->filled('edit')) {
                $editing = $this->recordQuery($definition['table'], (string) $request->query('edit'), $module === 'admin-users')->first();
                if ($module === 'locations' && $editing) {
                    $editing->packageIds = DB::table('PackageLocation')->where('locationId', $editing->id)->pluck('packageId')->implode(', ');
                    $editing->serverIds = DB::table('ProxyServer')->where('locationId', $editing->id)->pluck('id')->implode(', ');
                }
            }
            if ($module === 'roles-permissions') {
                $permissions = DB::table('Permission')->orderBy('name')->get(['id', 'name']);
                $roleId = (string) $request->query('permissions', '');
                if ($roleId !== '') $assignedPermissionIds = DB::table('RolePermission')->where('roleId', $roleId)->pluck('permissionId')->all();
            }
            if (in_array($module, ['locations', 'regions', 'proxy-servers', 'offers-campaigns', 'coupon-codes'], true)) {
                $countries = DB::table('Country')->orderBy('name')->get(['id', 'name', 'code', 'flag', 'enabled']);
                $regions = DB::table('Region')->orderBy('name')->get(['id', 'name', 'countryId']);
                $packages = DB::table('Package')->orderBy('displayOrder')->orderBy('name')->get(['id', 'name', 'slug']);
                $locations = DB::table('Location')->orderBy('name')->get(['id', 'name', 'city']);
                $servers = DB::table('ProxyServer')->orderBy('name')->get(['id', 'name', 'identifier']);
            }
            if ($module === 'support-tickets' && $request->filled('ticket')) {
                $ticketMessages = DB::table('TicketMessage')->where('ticketId', (string) $request->query('ticket'))->orderBy('createdAt')->get();
            }
            if (in_array($module, ['database-infrastructure', 'system-health'], true)) {
                $diagnostics = $this->diagnostics();
            }
            if ($module === 'backups-restore') {
                $backups = $this->backupItems();
            }
            if ($module === 'offers-campaigns' && $request->filled('analytics')) {
                $campaignId = (string) $request->query('analytics');
                abort_unless(DB::table('Campaign')->where('id', $campaignId)->exists(), 404);
                $eventCounts = DB::table('CampaignEvent')
                    ->where('campaignId', $campaignId)
                    ->select('eventType', DB::raw('COUNT(*) as count'))
                    ->groupBy('eventType')
                    ->pluck('count', 'eventType');
                $purchases = (int) ($eventCounts['PURCHASED'] ?? 0);
                $impressions = (int) ($eventCounts['IMPRESSION'] ?? 0);
                $revenue = DB::table('CampaignEvent')
                    ->where('campaignId', $campaignId)
                    ->where('eventType', 'PURCHASED')
                    ->get(['metadata'])
                    ->sum(function (object $event): float {
                        $metadata = json_decode((string) $event->metadata, true);
                        return is_array($metadata) && is_numeric($metadata['amount'] ?? null) ? (float) $metadata['amount'] : 0.0;
                    });
                $campaignAnalytics = [
                    'campaignId' => $campaignId,
                    'impressions' => $impressions,
                    'clicks' => (int) ($eventCounts['CLICK'] ?? 0),
                    'dismissals' => (int) ($eventCounts['DISMISSED'] ?? 0),
                    'checkoutStarts' => (int) ($eventCounts['CHECKOUT_STARTED'] ?? 0),
                    'successfulPurchases' => $purchases,
                    'attributedRevenue' => $revenue,
                    'conversionRate' => $impressions ? round($purchases / $impressions * 100, 2) : 0,
                ];
            }
        } catch (\Throwable) {
            $rows = collect();
        }

        return view('admin.module', compact('module', 'search', 'page', 'perPage', 'total', 'columns', 'rows', 'editing', 'permissions', 'assignedPermissionIds', 'ticketMessages', 'diagnostics', 'backups', 'campaignAnalytics', 'sortColumn', 'direction', 'countries', 'regions', 'packages', 'locations', 'servers') + [
            'title' => $definition['title'],
            'table' => $definition['table'],
            'editableFields' => self::EDITABLE[$module] ?? [],
        ]);
    }

    public function users(Request $request)
    {
        return $this->showUsers($request);
    }

    private function generalSettings()
    {
        $keys = ['applicationName', 'websiteUrl', 'chromeWebStoreUrl', 'supportEmail', 'supportUrl', 'guestAccessEnabled', 'guestSessionDurationDays', 'guestPackageSlug', 'defaultCurrency', 'timezone', 'registrationEnabled', 'emailVerificationRequired', 'contactInformation', 'facebookUrl', 'twitterUrl', 'privacyUrl', 'termsUrl'];
        $values = DB::table('GlobalSetting')->whereIn('key', $keys)->pluck('value', 'key')->map(fn ($value) => json_decode((string) $value, true) ?? $value)->all();
        $packages = DB::table('Package')->where('active', true)->orderBy('displayOrder')->get(['slug', 'name']);
        return view('admin.settings.general', compact('values', 'packages'));
    }

    public function saveGeneralSettings(Request $request)
    {
        $data = $request->validate([
            'applicationName' => ['required', 'string', 'max:191'], 'websiteUrl' => ['nullable', 'url', 'max:500'], 'chromeWebStoreUrl' => ['nullable', 'url', 'max:500'], 'supportEmail' => ['nullable', 'email', 'max:191'], 'supportUrl' => ['nullable', 'url', 'max:500'], 'guestAccessEnabled' => ['boolean'], 'guestSessionDurationDays' => ['required', 'integer', 'min:1', 'max:365'], 'guestPackageSlug' => ['required', 'string', 'exists:Package,slug'], 'defaultCurrency' => ['required', 'string', 'size:3'], 'timezone' => ['required', 'timezone'], 'registrationEnabled' => ['boolean'], 'emailVerificationRequired' => ['boolean'], 'contactInformation' => ['nullable', 'string', 'max:2000'], 'facebookUrl' => ['nullable', 'url', 'max:500'], 'twitterUrl' => ['nullable', 'url', 'max:500'], 'privacyUrl' => ['nullable', 'url', 'max:500'], 'termsUrl' => ['nullable', 'url', 'max:500'],
        ]);
        foreach ($data as $key => $value) DB::table('GlobalSetting')->updateOrInsert(['key' => $key], ['value' => json_encode($value, JSON_UNESCAPED_SLASHES), 'updatedAt' => now()]);
        $this->audit('UPDATE', 'GlobalSetting', 'general-settings', 'general-settings', ['fields' => array_keys($data)]);
        return redirect()->route('admin.module', 'general-settings')->with('status', 'General settings saved.');
    }

    private function appearanceSettings()
    {
        $record = DB::table('AppearanceSetting')->orderByDesc('updatedAt')->first();
        $tokens = $record ? (json_decode((string) $record->tokens, true) ?: []) : [];
        return view('admin.settings.appearance', ['record' => $record, 'tokens' => $tokens]);
    }

    private function emailSmtpSettings()
    {
        $keys = ['smtpHost', 'smtpPort', 'smtpUsername', 'smtpEncryption', 'smtpSenderEmail', 'smtpSenderName', 'connectionTimeout'];
        $values = DB::table('GlobalSetting')->whereIn('key', $keys)->pluck('value', 'key')->map(fn ($value) => json_decode((string) $value, true) ?? $value)->all();
        return view('admin.settings.smtp', compact('values'));
    }

    private function integrationSettings()
    {
        return view('admin.settings.integrations', [
            'testConfigured' => (bool) config('services.stripe.secret'),
            'liveConfigured' => (bool) env('STRIPE_LIVE_SECRET_KEY'),
            'webhookConfigured' => (bool) config('services.stripe.webhook_secret'),
        ]);
    }

    public function saveSmtpSettings(Request $request)
    {
        $data = $request->validate([
            'smtpHost' => ['required', 'string', 'max:255'], 'smtpPort' => ['required', 'integer', 'between:1,65535'],
            'smtpUsername' => ['nullable', 'string', 'max:255'], 'smtpEncryption' => ['nullable', 'in:tls,ssl,null'],
            'smtpSenderEmail' => ['required', 'email', 'max:255'], 'smtpSenderName' => ['required', 'string', 'max:255'],
            'connectionTimeout' => ['required', 'integer', 'between:1,120'], 'smtpPassword' => ['nullable', 'string', 'max:500'],
        ]);
        foreach ($data as $key => $value) {
            if ($key === 'smtpPassword' && $value === null) continue;
            DB::table('GlobalSetting')->updateOrInsert(['key' => $key], ['value' => json_encode($value), 'updatedAt' => now()]);
        }
        $this->audit('update', 'GlobalSetting', 'smtp', ['keys' => array_values(array_diff(array_keys($data), ['smtpPassword']))]);
        return redirect()->route('admin.module', 'email-smtp')->with('status', 'SMTP settings saved.');
    }

    public function saveAppearanceSettings(Request $request)
    {
        $data = $request->validate(['theme' => ['required', 'in:light,dark,system'], 'primary' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'secondary' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'background' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'sidebar' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'text' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'success' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'warning' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'error' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'radius' => ['required', 'in:small,medium,large,rounded'], 'published' => ['boolean']]);
        $id = (string) ($request->input('id') ?: Str::uuid());
        DB::table('AppearanceSetting')->updateOrInsert(['id' => $id], ['name' => 'default', 'tokens' => json_encode($data, JSON_UNESCAPED_SLASHES), 'published' => $request->boolean('published'), 'updatedAt' => now()]);
        $this->audit('UPDATE', 'AppearanceSetting', $id, 'appearance', ['fields' => array_keys($data)]);
        return redirect()->route('admin.module', 'appearance')->with('status', 'Appearance settings saved.');
    }

    public function usageExport(Request $request)
    {
        $from = $request->date('from')?->startOfDay() ?? now()->subDays(30)->startOfDay();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();
        $rows = DB::table('UsageRecord as record')->join('BandwidthUsage as usage', 'usage.id', '=', 'record.usageId')
            ->whereBetween('record.recordedAt', [$from, $to])->orderByDesc('record.recordedAt')
            ->get(['record.id', 'record.usageId', 'record.sessionId', 'record.downloadBytes', 'record.uploadBytes', 'record.recordedAt']);
        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'usage_id', 'session_id', 'download_bytes', 'upload_bytes', 'recorded_at']);
            foreach ($rows as $row) fputcsv($out, [(string) $row->id, (string) $row->usageId, (string) ($row->sessionId ?? ''), (string) $row->downloadBytes, (string) $row->uploadBytes, (string) $row->recordedAt]);
            fclose($out);
        }, 'veepro-usage-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function usageAnalytics(Request $request)
    {
        $from = $request->date('from')?->startOfDay() ?? now()->subDays(30)->startOfDay();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();
        $search = trim((string) $request->query('search', ''));
        $packageId = trim((string) $request->query('package', ''));
        $locationId = trim((string) $request->query('location', ''));
        $serverId = trim((string) $request->query('server', ''));
        $currency = strtoupper(trim((string) $request->query('currency', '')));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 25;
        $safe = static function (callable $query, mixed $fallback = null): mixed { try { return $query(); } catch (\Throwable) { return $fallback; } };
        $applyUsageFilters = function ($query) use ($packageId, $locationId, $serverId) {
            if ($packageId !== '') $query->whereExists(fn ($q) => $q->select(DB::raw(1))->from('BandwidthUsage as filterUsage')->join('Subscription as filterSubscription', 'filterSubscription.userId', '=', 'filterUsage.userId')->whereColumn('filterUsage.id', 'record.usageId')->where('filterSubscription.packageId', $packageId));
            if ($locationId !== '') $query->whereExists(fn ($q) => $q->select(DB::raw(1))->from('ProxySession as filterSession')->join('ProxyServer as filterServer', 'filterServer.id', '=', 'filterSession.serverId')->whereColumn('filterSession.id', 'record.sessionId')->where('filterServer.locationId', $locationId));
            if ($serverId !== '') $query->whereExists(fn ($q) => $q->select(DB::raw(1))->from('ProxySession as filterSession')->whereColumn('filterSession.id', 'record.sessionId')->where('filterSession.serverId', $serverId));
            return $query;
        };
        $totals = $safe(fn () => $applyUsageFilters(DB::table('UsageRecord as record')->whereBetween('record.recordedAt', [$from, $to]))->selectRaw('COALESCE(SUM(record.downloadBytes),0) download, COALESCE(SUM(record.uploadBytes),0) upload, COUNT(*) records')->first(), (object) ['download' => 0, 'upload' => 0, 'records' => 0]);
        $active = $safe(fn () => DB::table('ProxySession')->where('status', 'CONNECTED')->count(), 0);
        $recordsQuery = $applyUsageFilters(DB::table('UsageRecord as record')->leftJoin('BandwidthUsage as usage', 'usage.id', '=', 'record.usageId')->whereBetween('record.recordedAt', [$from, $to]));
        if ($search !== '') $recordsQuery->where(function ($query) use ($search): void { $query->where('record.id', 'like', '%'.$search.'%')->orWhere('record.sessionId', 'like', '%'.$search.'%')->orWhere('record.usageId', 'like', '%'.$search.'%'); });
        $records = $safe(fn () => $recordsQuery->orderByDesc('record.recordedAt')->paginate($perPage, ['record.id', 'record.usageId', 'record.sessionId', 'record.downloadBytes', 'record.uploadBytes', 'record.recordedAt'], 'page', $page), collect());
        $chart = $safe(fn () => $applyUsageFilters(DB::table('UsageRecord as record')->whereBetween('record.recordedAt', [$from, $to]))->selectRaw('DATE(record.recordedAt) as day, SUM(record.downloadBytes) as download, SUM(record.uploadBytes) as upload')->groupByRaw('DATE(record.recordedAt)')->orderBy('day')->get(), collect());
        $byLocation = $safe(fn () => DB::table('UsageRecord as record')->join('ProxySession as session', 'session.id', '=', 'record.sessionId')->join('ProxyServer as server', 'server.id', '=', 'session.serverId')->join('Location as location', 'location.id', '=', 'server.locationId')->whereBetween('record.recordedAt', [$from, $to])->select('location.name')->selectRaw('SUM(record.downloadBytes + record.uploadBytes) as bytes')->groupBy('location.id', 'location.name')->orderByDesc('bytes')->limit(6)->get(), collect());
        $byPackage = $safe(fn () => DB::table('UsageRecord as record')->join('BandwidthUsage as usage', 'usage.id', '=', 'record.usageId')->join('Subscription as subscription', 'subscription.userId', '=', 'usage.userId')->join('Package as package', 'package.id', '=', 'subscription.packageId')->whereBetween('record.recordedAt', [$from, $to])->select('package.name')->selectRaw('SUM(record.downloadBytes + record.uploadBytes) as bytes')->groupBy('package.id', 'package.name')->orderByDesc('bytes')->limit(6)->get(), collect());
        $recent = $safe(fn () => DB::table('ProxySession as session')->leftJoin('User as user', 'user.id', '=', 'session.userId')->leftJoin('ProxyServer as server', 'server.id', '=', 'session.serverId')->orderByDesc('session.startedAt')->limit(6)->get(['session.id', 'session.status', 'session.startedAt', 'user.email', 'server.name']), collect());
        $grossRevenue = $safe(fn () => DB::table('Payment')->where('status', 'succeeded')->when($currency !== '', fn ($q) => $q->where('currency', $currency))->whereBetween('createdAt', [$from, $to])->selectRaw('currency, SUM(amount) as amount, COUNT(*) as count')->groupBy('currency')->get(), collect());
        $refunds = $safe(fn () => DB::table('Refund')->where('status', 'succeeded')->whereBetween('createdAt', [$from, $to])->selectRaw('currency, SUM(amount) as amount')->groupBy('currency')->get(), collect());
        $subscriptionCounts = $safe(fn () => DB::table('Subscription')->whereBetween('createdAt', [$from, $to])->selectRaw('DATE(createdAt) as day, COUNT(*) as newSubscriptions')->groupByRaw('DATE(createdAt)')->orderBy('day')->get(), collect());
        $registrationCounts = $safe(fn () => DB::table('User')->whereBetween('createdAt', [$from, $to])->selectRaw('DATE(createdAt) as day, COUNT(*) as registrations')->groupByRaw('DATE(createdAt)')->orderBy('day')->get(), collect());
        $activeSubscriptions = $safe(fn () => DB::table('Subscription')->whereIn('status', ['ACTIVE', 'TRIALING'])->count(), 0);
        $connectionCounts = $safe(fn () => DB::table('ProxySession')->whereBetween('startedAt', [$from, $to])->selectRaw("SUM(status = 'CONNECTED') as successful, SUM(status = 'FAILED') as failed, COUNT(*) as total")->first(), (object) ['successful' => 0, 'failed' => 0, 'total' => 0]);
        $serverHealth = $safe(function () {
            $total = DB::table('ProxyServer')->count();
            $maintenance = DB::table('ProxyServer')->where('maintenance', true)->count();
            $online = DB::table('ServerHealth as health')->where('health.status', 'ONLINE')->whereRaw('health.checkedAt = (SELECT MAX(h2.checkedAt) FROM ServerHealth h2 WHERE h2.serverId = health.serverId)')->count();
            return compact('total', 'maintenance', 'online');
        }, ['total' => 0, 'maintenance' => 0, 'online' => 0]);
        $packageDistribution = $safe(fn () => DB::table('Subscription as subscription')->join('Package as package', 'package.id', '=', 'subscription.packageId')->whereIn('subscription.status', ['ACTIVE', 'TRIALING'])->select('package.name')->selectRaw('COUNT(*) as count')->groupBy('package.id', 'package.name')->orderByDesc('count')->get(), collect());
        $locationBandwidth = $byLocation;
        $packages = $safe(fn () => DB::table('Package')->orderBy('displayOrder')->get(['id', 'name']), collect());
        $locations = $safe(fn () => DB::table('Location')->orderBy('name')->get(['id', 'name']), collect());
        $servers = $safe(fn () => DB::table('ProxyServer')->orderBy('name')->get(['id', 'name']), collect());
        $currencies = $safe(fn () => DB::table('Payment')->whereNotNull('currency')->distinct()->orderBy('currency')->pluck('currency'), collect());
        $audience = [
            'users' => $safe(fn () => DB::table('User')->count(), 0),
            'guests' => $safe(fn () => DB::table('GuestAccount')->distinct('userId')->count('userId'), 0),
            'premium' => $safe(fn () => DB::table('Subscription')->whereIn('status', ['ACTIVE', 'TRIALING'])->distinct('userId')->count('userId'), 0),
            'new' => $safe(fn () => DB::table('User')->whereBetween('createdAt', [$from, $to])->count(), 0),
        ];
        $revenueMetrics = [
            'failedPayments' => $safe(fn () => DB::table('Payment')->where('status', '!=', 'succeeded')->whereBetween('createdAt', [$from, $to])->count(), 0),
            'payingUsers' => $safe(fn () => DB::table('Payment')->where('status', 'succeeded')->whereBetween('createdAt', [$from, $to])->distinct('userId')->count('userId'), 0),
            'monthlySubscriptions' => $safe(fn () => DB::table('Subscription')->where('billingCycle', 'monthly')->whereIn('status', ['ACTIVE', 'TRIALING'])->count(), 0),
            'yearlySubscriptions' => $safe(fn () => DB::table('Subscription')->where('billingCycle', 'yearly')->whereIn('status', ['ACTIVE', 'TRIALING'])->count(), 0),
        ];
        $avgDuration = $safe(fn () => DB::table('ProxySession')->whereBetween('startedAt', [$from, $to])->whereNotNull('endedAt')->selectRaw('AVG(TIMESTAMPDIFF(SECOND, startedAt, endedAt)) as seconds')->value('seconds'), null);
        return view('admin.usage-analytics.index', compact('from', 'to', 'search', 'packageId', 'locationId', 'serverId', 'currency', 'records', 'chart', 'byLocation', 'byPackage', 'recent', 'active', 'totals', 'grossRevenue', 'refunds', 'subscriptionCounts', 'registrationCounts', 'activeSubscriptions', 'connectionCounts', 'serverHealth', 'packageDistribution', 'locationBandwidth', 'packages', 'locations', 'servers', 'currencies', 'audience', 'revenueMetrics', 'avgDuration'));
    }

    private function showUsers(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = strtoupper(trim((string) $request->query('status', '')));
        $verification = (string) $request->query('verification', '');
        $packageId = trim((string) $request->query('package', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 20;
        $rows = collect();
        $editing = null;
        $stats = ['total' => null, 'verified' => null, 'active' => null, 'premium' => null];
        $packages = collect();

        try {
            $query = DB::table('User as user')->select(['user.id', 'user.name', 'user.email', 'user.emailVerifiedAt', 'user.createdAt'])
                ->selectSub(DB::table('Subscription as subscription')->select('status')->whereColumn('subscription.userId', 'user.id')->orderByDesc('subscription.createdAt')->limit(1), 'subscriptionStatus')
                ->selectSub(DB::table('Subscription as subscription')->join('Package as package', 'package.id', '=', 'subscription.packageId')->select('package.name')->whereColumn('subscription.userId', 'user.id')->orderByDesc('subscription.createdAt')->limit(1), 'packageName')
                ->selectSub(DB::table('Subscription as subscription')->select('packageId')->whereColumn('subscription.userId', 'user.id')->orderByDesc('subscription.createdAt')->limit(1), 'packageId');
            if ($search !== '') {
                $query->where(function ($builder) use ($search): void {
                    $builder->where('user.name', 'like', '%'.$search.'%')->orWhere('user.email', 'like', '%'.$search.'%');
                });
            }
            if ($status !== '') $query->whereExists(fn ($builder) => $builder->select(DB::raw(1))->from('Subscription as subscription')->whereColumn('subscription.userId', 'user.id')->where('subscription.status', $status));
            if ($verification === 'verified') $query->whereNotNull('user.emailVerifiedAt');
            if ($verification === 'unverified') $query->whereNull('user.emailVerifiedAt');
            if ($packageId !== '') $query->whereExists(fn ($builder) => $builder->select(DB::raw(1))->from('Subscription as subscription')->whereColumn('subscription.userId', 'user.id')->where('subscription.packageId', $packageId));
            $total = (clone $query)->count('user.id');
            $rows = $query->orderByDesc('user.createdAt')->offset(($page - 1) * $perPage)->limit($perPage)->get();
            $stats = [
                'total' => DB::table('User')->count(),
                'verified' => DB::table('User')->whereNotNull('emailVerifiedAt')->count(),
                'active' => DB::table('Subscription')->whereIn('status', ['ACTIVE', 'TRIALING'])->distinct('userId')->count('userId'),
                'premium' => DB::table('Subscription')->whereIn('status', ['ACTIVE', 'TRIALING'])->whereNotNull('packageId')->distinct('userId')->count('userId'),
            ];
            $packages = DB::table('Package')->orderBy('displayOrder')->orderBy('name')->get(['id', 'name']);
            if ($request->filled('edit')) $editing = DB::table('User')->where('id', (string) $request->query('edit'))->first(['id', 'name', 'email', 'phone']);
        } catch (\Throwable) {
            $total = 0;
        }

        return view('admin.users.index', compact('rows', 'total', 'page', 'perPage', 'search', 'status', 'verification', 'packageId', 'packages', 'editing', 'stats'));
    }

    private function showAdministrators(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 20;
        $query = DB::table('User as user')
            ->select(['user.id', 'user.name', 'user.email', 'user.phone', 'user.createdAt'])
            ->selectSub(DB::table('UserRole as link')->join('Role as role', 'role.id', '=', 'link.roleId')->selectRaw("GROUP_CONCAT(role.name ORDER BY role.name SEPARATOR ', ')")->whereColumn('link.userId', 'user.id'), 'roleNames')
            ->whereExists(fn ($roles) => $roles->selectRaw('1')->from('UserRole as link')->join('Role as role', 'role.id', '=', 'link.roleId')->whereColumn('link.userId', 'user.id')->whereIn(DB::raw('UPPER(role.name)'), ['ADMIN', 'SUPER_ADMIN']));
        if ($search !== '') $query->where(fn ($builder) => $builder->where('user.name', 'like', "%{$search}%")->orWhere('user.email', 'like', "%{$search}%"));
        $total = (clone $query)->count('user.id');
        $rows = $query->orderBy('user.name')->offset(($page - 1) * $perPage)->limit($perPage)->get();
        $roles = DB::table('Role')->orderBy('name')->get(['id', 'name']);
        $editing = $request->filled('edit') ? DB::table('User')->where('id', (string) $request->query('edit'))->first(['id', 'name', 'email', 'phone']) : null;
        if ($editing) $editing->roleId = DB::table('UserRole')->where('userId', $editing->id)->value('roleId');
        return view('admin.administrators.index', compact('rows', 'total', 'page', 'perPage', 'search', 'roles', 'editing'));
    }

    private function showRolesPermissions(Request $request)
    {
        $roles = DB::table('Role as role')->select(['role.id', 'role.name'])
            ->selectSub(DB::table('UserRole')->selectRaw('COUNT(*)')->whereColumn('UserRole.roleId', 'role.id'), 'administratorCount')->orderBy('role.name')->get();
        $permissions = DB::table('Permission')->orderBy('name')->get(['id', 'name']);
        $editing = $request->filled('edit') ? DB::table('Role')->where('id', (string) $request->query('edit'))->first() : null;
        $permissionRoleId = (string) $request->query('permissions', '');
        $permissionRole = $permissionRoleId !== '' ? $roles->firstWhere('id', $permissionRoleId) : null;
        $assignedPermissionIds = $permissionRoleId !== '' ? DB::table('RolePermission')->where('roleId', $permissionRoleId)->pluck('permissionId')->all() : [];
        return view('admin.roles.index', compact('roles', 'permissions', 'editing', 'permissionRole', 'assignedPermissionIds'));
    }

    public function testStripe(Request $request)
    {
        $mode = $request->input('mode') === 'live' ? 'live' : 'test';
        $key = $mode === 'live' ? 'STRIPE_LIVE_SECRET_KEY' : 'STRIPE_TEST_SECRET_KEY';
        $secret = (string) (($mode === 'live' ? config('services.veepro.stripe_live_secret') : config('services.veepro.stripe_test_secret')) ?: config('services.veepro.stripe_secret'));
        if ($secret === '') {
            return redirect()->route('admin.module', 'integrations')->withErrors(['stripe' => "Configure the {$mode} Stripe secret key on the server first."]);
        }
        try {
            (new StripeClient($secret))->balance->retrieve();
        } catch (\Throwable) {
            return redirect()->route('admin.module', 'integrations')->withErrors(['stripe' => 'Stripe rejected the configured credentials.']);
        }
        return redirect()->route('admin.module', 'integrations')->with('status', "Stripe {$mode} credentials verified against Stripe.");
    }

    public function createBackup()
    {
        $directory = (string) config('services.veepro.backup_dir');
        $db = config('database.connections.mysql');
        if ($directory === '' || ! is_array($db)) {
            return redirect()->route('admin.module', 'backups-restore')->withErrors(['backup' => 'BACKUP_DIR and MySQL configuration are required for backups.']);
        }
        if (! is_dir($directory) && ! @mkdir($directory, 0750, true) && ! is_dir($directory)) {
            return redirect()->route('admin.module', 'backups-restore')->withErrors(['backup' => 'The configured backup directory is not writable.']);
        }
        $name = 'veepro-'.now()->format('Y-m-d-His').'.sql';
        $output = rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$name;
        $process = new Process([
            'mysqldump', '--host', (string) ($db['host'] ?? '127.0.0.1'),
            '--port', (string) ($db['port'] ?? 3306), '--user', (string) ($db['username'] ?? ''),
            '--single-transaction', '--quick', '--result-file', $output, (string) ($db['database'] ?? ''),
        ]);
        $process->setEnv(['MYSQL_PWD' => (string) ($db['password'] ?? ''), 'PATH' => getenv('PATH') ?: '/usr/local/bin:/usr/bin:/bin']);
        $process->setTimeout(300);
        $process->run();
        if (! $process->isSuccessful() || ! is_file($output)) {
            @unlink($output);
            return redirect()->route('admin.module', 'backups-restore')->withErrors(['backup' => 'mysqldump failed; no backup was created.']);
        }
        $this->audit('CREATE', 'Backup', $name, 'backups-restore');
        return redirect()->route('admin.module', 'backups-restore')->with('status', "Backup {$name} created.");
    }

    public function deleteBackup(string $name)
    {
        $directory = (string) config('services.veepro.backup_dir');
        $safeName = basename($name);
        abort_unless($directory !== '' && $safeName === $name && str_ends_with($safeName, '.sql'), 422, 'Invalid backup name');
        $file = rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$safeName;
        abort_unless(is_file($file), 404, 'Backup not found');
        unlink($file);
        $this->audit('DELETE', 'Backup', $safeName, 'backups-restore');
        return redirect()->route('admin.module', 'backups-restore')->with('status', "Backup {$safeName} deleted.");
    }

    public function saveRolePermissions(Request $request, string $id)
    {
        $role = DB::table('Role')->where('id', $id)->first();
        abort_unless($role, 404);
        abort_if(strtoupper((string) $role->name) === 'SUPER_ADMIN', 422, 'The super administrator role has implicit full access');
        $data = $request->validate(['permissionIds' => ['nullable', 'array'], 'permissionIds.*' => ['string', 'exists:Permission,id']]);
        DB::transaction(function () use ($id, $data): void {
            DB::table('RolePermission')->where('roleId', $id)->delete();
            $ids = array_values(array_unique($data['permissionIds'] ?? []));
            if ($ids !== []) DB::table('RolePermission')->insert(array_map(fn (string $permissionId): array => ['roleId' => $id, 'permissionId' => $permissionId], $ids));
        });
        $this->audit('UPDATE_PERMISSIONS', 'Role', $id, 'roles-permissions', ['permissionCount' => count($data['permissionIds'] ?? [])]);
        return redirect()->route('admin.module', ['module' => 'roles-permissions', 'permissions' => $id])->with('status', 'Role permissions updated.');
    }

    public function addTicketMessage(Request $request, string $id)
    {
        abort_unless(DB::table('SupportTicket')->where('id', $id)->exists(), 404);
        $data = $request->validate(['body' => ['required', 'string', 'max:10000'], 'internal' => ['boolean']]);
        $messageId = (string) Str::uuid();
        DB::table('TicketMessage')->insert(['id' => $messageId, 'ticketId' => $id, 'authorEmail' => (string) auth()->user()->email, 'body' => $data['body'], 'internal' => (bool) ($data['internal'] ?? false), 'createdAt' => now()]);
        $this->audit('CREATE', 'TicketMessage', $messageId, 'support-tickets', ['ticketId' => $id]);
        return redirect()->route('admin.module', ['module' => 'support-tickets', 'ticket' => $id])->with('status', 'Support reply added.');
    }

    public function updateFeedback(Request $request, string $id)
    {
        $record = DB::table('Feedback')->where('id', $id)->first();
        abort_unless($record, 404);
        $data = $request->validate(['reviewed' => ['sometimes', 'boolean'], 'resolved' => ['sometimes', 'boolean']]);
        DB::table('Feedback')->where('id', $id)->update([...$data, 'updatedAt' => now()]);
        $this->audit('UPDATE', 'Feedback', $id, 'user-feedback', $data);
        return redirect()->route('admin.module', 'user-feedback')->with('status', 'Feedback status updated.');
    }

    public function cancelSubscription(Request $request, string $id)
    {
        $subscription = DB::table('Subscription')->where('id', $id)->first();
        $secret = $this->stripeSecret();
        abort_unless($subscription?->stripeSubscriptionId && $secret, 422, 'Subscription is not linked to Stripe.');
        $immediately = $request->boolean('immediately');
        try {
            $stripe = new StripeClient($secret);
            if ($immediately) $stripe->subscriptions->cancel($subscription->stripeSubscriptionId);
            else $stripe->subscriptions->update($subscription->stripeSubscriptionId, ['cancel_at_period_end' => true]);
        } catch (\Throwable) {
            return redirect()->route('admin.module', 'subscriptions')->withErrors(['subscription' => 'Stripe rejected the cancellation.']);
        }
        DB::table('Subscription')->where('id', $id)->update(['status' => $immediately ? 'CANCELED' : $subscription->status, 'canceledAt' => $immediately ? now() : $subscription->canceledAt]);
        return redirect()->route('admin.module', 'subscriptions')->with('status', 'Subscription cancellation updated.');
    }

    public function changeSubscription(Request $request, string $id)
    {
        $data = $request->validate(['packageSlug' => ['required', 'string'], 'billingCycle' => ['required', 'in:monthly,yearly']]);
        $subscription = DB::table('Subscription')->where('id', $id)->first();
        $package = DB::table('Package')->where('slug', $data['packageSlug'])->where('active', true)->first();
        $secret = $this->stripeSecret();
        abort_unless($subscription && $package && $subscription->stripeSubscriptionId && $secret, 422, 'Subscription or target Stripe configuration is unavailable.');
        $price = $data['billingCycle'] === 'yearly' ? $package->stripeYearlyPriceId : $package->stripeMonthlyPriceId;
        abort_unless($price, 422, 'The target package has no configured Stripe price for this billing cycle.');
        try {
            $stripe = new StripeClient($secret);
            $remote = $stripe->subscriptions->retrieve($subscription->stripeSubscriptionId);
            $item = $remote->items->data[0] ?? null;
            abort_unless($item, 422, 'Stripe subscription has no billable item.');
            $stripe->subscriptions->update($subscription->stripeSubscriptionId, ['items' => [['id' => $item->id, 'price' => $price]], 'proration_behavior' => 'create_prorations']);
        } catch (\Throwable) {
            return redirect()->route('admin.module', 'subscriptions')->withErrors(['subscription' => 'Stripe rejected the subscription change.']);
        }
        DB::transaction(function () use ($id, $subscription, $package, $data): void {
            DB::table('Subscription')->where('id', $id)->update(['packageId' => $package->id, 'billingCycle' => $data['billingCycle'], 'status' => 'ACTIVE', 'canceledAt' => null]);
            DB::table('SubscriptionHistory')->insert(['id' => (string) Str::uuid(), 'subscriptionId' => $id, 'status' => 'ACTIVE', 'metadata' => json_encode(['packageId' => $package->id, 'billingCycle' => $data['billingCycle'], 'previousPackageId' => $subscription->packageId], JSON_UNESCAPED_SLASHES), 'createdAt' => now()]);
        });
        return redirect()->route('admin.module', 'subscriptions')->with('status', 'Subscription package updated.');
    }

    public function resumeSubscription(string $id)
    {
        $subscription = DB::table('Subscription')->where('id', $id)->first();
        $secret = $this->stripeSecret();
        abort_unless($subscription?->stripeSubscriptionId && $secret, 422, 'Subscription is not linked to Stripe.');
        try {
            (new StripeClient($secret))->subscriptions->update($subscription->stripeSubscriptionId, ['cancel_at_period_end' => false]);
        } catch (\Throwable) {
            return redirect()->route('admin.module', 'subscriptions')->withErrors(['subscription' => 'Stripe rejected the resume request.']);
        }
        DB::table('Subscription')->where('id', $id)->update(['status' => 'ACTIVE', 'canceledAt' => null]);
        return redirect()->route('admin.module', 'subscriptions')->with('status', 'Subscription resumed.');
    }

    public function testSmtp()
    {
        $response = app(\App\Http\Controllers\Api\V1\EmailController::class)->testConnection();
        return $response->getStatusCode() < 300
            ? redirect()->route('admin.module', 'email-smtp')->with('status', 'SMTP connection verified.')
            : redirect()->route('admin.module', 'email-smtp')->withErrors(['smtp' => 'SMTP connection failed.']);
    }

    public function sendSmtpTest(Request $request)
    {
        $response = app(\App\Http\Controllers\Api\V1\EmailController::class)->sendTest($request);
        return $response->getStatusCode() < 300
            ? redirect()->route('admin.module', 'email-smtp')->with('status', 'SMTP test email sent.')
            : redirect()->route('admin.module', 'email-smtp')->withErrors(['smtp' => 'SMTP test email failed.']);
    }

    public function restoreEmailTemplate(string $id)
    {
        $response = app(\App\Http\Controllers\Api\V1\EmailController::class)->restoreTemplate($id);
        return $response->getStatusCode() < 300
            ? redirect()->route('admin.module', 'email-templates')->with('status', 'Email template restored.')
            : redirect()->route('admin.module', 'email-templates')->withErrors(['template' => 'Email template could not be restored.']);
    }

    public function sendEmailTemplateTest(Request $request, string $id)
    {
        $response = app(\App\Http\Controllers\Api\V1\EmailController::class)->sendTemplateTest($request, $id);
        return $response->getStatusCode() < 300
            ? redirect()->route('admin.module', 'email-templates')->with('status', 'Template test email sent.')
            : redirect()->route('admin.module', 'email-templates')->withErrors(['template' => 'Template test email failed.']);
    }

    private function stripeSecret(): ?string
    {
        return config('services.veepro.stripe_secret') ?: (app()->environment('production') ? config('services.veepro.stripe_live_secret') : config('services.veepro.stripe_test_secret'));
    }

    public function store(Request $request, string $module)
    {
        abort_unless(isset(self::MODULES[$module], self::EDITABLE[$module]), 404);
        $definition = self::MODULES[$module];
        if ($module === 'admin-users') {
            $data = $request->validate(['email' => ['required', 'email', 'max:191', 'unique:User,email'], 'name' => ['required', 'string', 'max:191'], 'phone' => ['nullable', 'string', 'max:191'], 'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'], 'roleId' => ['required', 'string', 'exists:Role,id']]);
            $role = DB::table('Role')->where('id', $data['roleId'])->first();
            $this->ensureRoleAssignmentAllowed($role);
            $adminId = (string) Str::uuid();
            DB::transaction(function () use ($data, $role, $adminId): void {
                DB::table('User')->insert(['id' => $adminId, 'email' => strtolower($data['email']), 'name' => $data['name'] ?? null, 'phone' => $data['phone'] ?? null, 'passwordHash' => password_hash($data['password'], PASSWORD_BCRYPT), 'emailVerifiedAt' => now(), 'createdAt' => now(), 'updatedAt' => now()]);
                DB::table('UserRole')->insert(['userId' => $adminId, 'roleId' => $role->id]);
            });
            $this->audit('CREATE', 'User', $adminId, 'admin-users', ['roleId' => $role->id]);
            return redirect()->route('admin.module', $module)->with('status', 'Administrator created.');
        }
        $payload = $this->validatedPayload($request, $module, $definition['table']);
        if ($definition['table'] === 'GlobalSetting') {
            abort_unless(isset($payload['key']), 422, 'A setting key is required');
            DB::table($definition['table'])->updateOrInsert(['key' => $payload['key']], ['value' => $payload['value'] ?? null, 'updatedAt' => now()]);
            $this->audit('UPSERT', $definition['table'], (string) $payload['key'], $module, ['fields' => ['value']]);
            return redirect()->route('admin.module', $module)->with('status', $definition['title'].' saved.');
        }
        $id = (string) Str::uuid();
        $payload['id'] = $id;
        if ($module === 'support-tickets') {
            $payload['ticketNumber'] = 'TKT-'.now()->format('YmdHis').'-'.strtoupper(Str::random(5));
            $payload['category'] ??= 'general';
            $payload['priority'] ??= 'normal';
            $payload['status'] ??= 'OPEN';
        }
        $this->setTimestamps($payload, true, $definition['table']);
        if ($module === 'locations') $this->locationRelationIds($request);
        DB::table($definition['table'])->insert($payload);
        if ($module === 'locations') $this->syncLocationRelations($id, $request);
        $this->audit('CREATE', $definition['table'], $id, $module, ['fields' => array_values(array_diff(array_keys($payload), ['passwordHash', 'passwordEncrypted', 'value']))]);

        return redirect()->route('admin.module', $module)->with('status', $definition['title'].' record created.');
    }

    public function update(Request $request, string $module, string $id)
    {
        abort_unless(isset(self::MODULES[$module], self::EDITABLE[$module]), 404);
        $definition = self::MODULES[$module];
        $record = $this->recordQuery($definition['table'], $id, $module === 'admin-users');
        abort_unless($record->exists(), 404);
        $payload = $this->validatedPayload($request, $module, $definition['table'], true);
        if ($module === 'admin-users') {
            $roleId = $request->input('roleId');
            if ($roleId !== null && $roleId !== '') {
                $role = DB::table('Role')->where('id', $roleId)->first();
                $this->ensureRoleAssignmentAllowed($role);
                $isSuper = DB::table('UserRole as link')->join('Role as role', 'role.id', '=', 'link.roleId')->where('link.userId', $id)->whereRaw('UPPER(role.name) = ?', ['SUPER_ADMIN'])->exists();
                if ($isSuper && strtoupper((string) $role->name) !== 'SUPER_ADMIN' && DB::table('UserRole as link')->join('Role as role', 'role.id', '=', 'link.roleId')->whereRaw('UPPER(role.name) = ?', ['SUPER_ADMIN'])->count() <= 1) {
                    throw ValidationException::withMessages(['roleId' => 'The last super administrator cannot be demoted.']);
                }
                DB::transaction(function () use ($id, $role): void {
                    DB::table('UserRole')->where('userId', $id)->delete();
                    DB::table('UserRole')->insert(['userId' => $id, 'roleId' => $role->id]);
                });
            }
            unset($payload['roleId']);
        }
        if ($definition['table'] === 'GlobalSetting') {
            if (isset($payload['key']) && $payload['key'] !== $id) {
                DB::table($definition['table'])->where('key', $id)->delete();
                DB::table($definition['table'])->updateOrInsert(['key' => $payload['key']], ['value' => $payload['value'] ?? null, 'updatedAt' => now()]);
            } else {
                $record->update(['value' => $payload['value'] ?? null, 'updatedAt' => now()]);
            }
            $this->audit('UPDATE', $definition['table'], $id, $module, ['fields' => ['key', 'value']]);
            return redirect()->route('admin.module', $module)->with('status', $definition['title'].' updated.');
        }
        $this->setTimestamps($payload, false, $definition['table']);
        if ($module === 'locations') $this->locationRelationIds($request);
        $record->update($payload);
        if ($module === 'locations') $this->syncLocationRelations($id, $request);
        $this->audit('UPDATE', $definition['table'], $id, $module, ['fields' => array_values(array_diff(array_keys($payload), ['passwordHash', 'passwordEncrypted']))]);

        return redirect()->route('admin.module', $module)->with('status', $definition['title'].' record updated.');
    }

    public function destroy(Request $request, string $module, string $id)
    {
        abort_unless(isset(self::MODULES[$module], self::EDITABLE[$module]), 404);
        $definition = self::MODULES[$module];
        $query = $this->recordQuery($definition['table'], $id, $module === 'admin-users');
        abort_unless($query->exists(), 404);
        if ($module === 'admin-users') {
            $roles = DB::table('UserRole as link')->join('Role as role', 'role.id', '=', 'link.roleId')->where('link.userId', $id)->pluck('role.name')->map(fn ($name): string => strtoupper((string) $name));
            abort_unless($roles->contains(fn ($name) => in_array($name, ['ADMIN', 'SUPER_ADMIN'], true)), 404, 'Administrator not found');
            if ($roles->contains('SUPER_ADMIN') && DB::table('UserRole as link')->join('Role as role', 'role.id', '=', 'link.roleId')->whereRaw('UPPER(role.name) = ?', ['SUPER_ADMIN'])->count() <= 1) {
                throw ValidationException::withMessages(['admin' => 'The last super administrator cannot be deleted.']);
            }
            DB::transaction(function () use ($id): void {
                DB::table('UserRole')->where('userId', $id)->delete();
                DB::table('personal_access_tokens')->where('tokenable_type', \App\Models\User::class)->where('tokenable_id', $id)->delete();
                DB::table('User')->where('id', $id)->delete();
            });
            $this->audit('DELETE', 'User', $id, $module);
            return redirect()->route('admin.module', $module)->with('status', 'Administrator removed.');
        }
        if ($module === 'countries') {
            abort_unless(Schema::hasColumn($definition['table'], 'enabled'), 422, 'Country archiving is not supported by this schema');
            $query->update(['enabled' => false]);
            $this->audit('ARCHIVE', $definition['table'], $id, $module);
            return redirect()->route('admin.module', $module)->with('status', 'Country disabled and removed from the active catalog.');
        }
        if ($module === 'regions') {
            try {
                $query->delete();
            } catch (\Throwable) {
                return redirect()->route('admin.module', $module)->withErrors(['module' => 'Reassign dependent locations before removing this region.']);
            }
            $this->audit('DELETE', $definition['table'], $id, $module);
            return redirect()->route('admin.module', $module)->with('status', 'Region removed.');
        }
        if ($module === 'packages') {
            if ($request->boolean('permanent')) {
                abort_if(DB::table('Subscription')->where('packageId', $id)->exists(), 422, 'This package has subscription history and can only be archived.');
                try {
                    DB::transaction(function () use ($id): void {
                        DB::table('PackageLocation')->where('packageId', $id)->delete();
                        DB::table('Package')->where('id', $id)->delete();
                    });
                } catch (\Throwable) {
                    return redirect()->route('admin.module', $module)->withErrors(['module' => 'This package is referenced by protected records and cannot be permanently deleted. Archive it instead.']);
                }
                $this->audit('DELETE', 'Package', $id, $module, ['permanent' => true]);
                return redirect()->route('admin.module', $module)->with('status', 'Package permanently deleted.');
            }
            abort_if(DB::table('Subscription')->where('packageId', $id)->whereIn('status', ['ACTIVE', 'TRIALING'])->exists(), 422, 'Package is assigned to active subscriptions and cannot be archived.');
            $defaultValue = DB::table('GlobalSetting')->where('key', 'defaultFreePackageId')->value('value');
            $defaultId = json_decode((string) $defaultValue, true);
            $defaultId = json_last_error() === JSON_ERROR_NONE ? $defaultId : $defaultValue;
            abort_if((string) $defaultId === $id, 422, 'Change the default free package before archiving it.');
            $query->update(['active' => false]);
            $this->audit('ARCHIVE', $definition['table'], $id, $module);
            return redirect()->route('admin.module', $module)->with('status', 'Package archived and removed from the active catalog.');
        }
        if ($module === 'proxy-servers') {
            $query->update(['enabled' => false, 'maintenance' => true]);
            $this->audit('ARCHIVE', $definition['table'], $id, $module);
            return redirect()->route('admin.module', $module)->with('status', 'Proxy server archived and removed from active availability.');
        }
        if ($module === 'coupon-codes') {
            $query->update(['active' => false, 'updatedAt' => now()]);
            $this->audit('ARCHIVE', $definition['table'], $id, $module);
            return redirect()->route('admin.module', $module)->with('status', 'Coupon disabled and removed from active use.');
        }
        if (in_array($module, ['feature-manager', 'notifications', 'offers-campaigns'], true) && Schema::hasColumn($definition['table'], 'active')) {
            $query->update(['active' => false, ...($this->hasColumn($definition['table'], 'updatedAt') ? ['updatedAt' => now()] : [])]);
        } else {
            $query->delete();
        }
        $this->audit('DELETE', $definition['table'], $id, $module);

        return redirect()->route('admin.module', $module)->with('status', $definition['title'].' record removed.');
    }

    public function bulkDelete(Request $request, string $module)
    {
        abort_unless(isset(self::MODULES[$module], self::EDITABLE[$module]), 404);
        abort_if(in_array($module, ['admin-users', 'roles-permissions', 'payments', 'subscriptions', 'invoices', 'refunds', 'proxy-sessions', 'usage-analytics', 'usage-records', 'bandwidth-usage', 'audit-logs', 'backups-restore', 'login-attempts', 'stripe-webhook-events', 'email-delivery-logs'], true), 403, 'Bulk deletion is not available for protected records.');
        $ids = collect($request->input('ids', []))->filter(fn ($id) => is_string($id) && $id !== '')->unique()->values();
        abort_if($ids->isEmpty(), 422, 'Select at least one record.');
        $definition = self::MODULES[$module];
        $result = $this->bulkActions->delete($ids->all(),
            function (string $id) use ($module, $definition): bool {
                if ($module !== 'users') return $this->recordQuery($definition['table'], $id, false)->exists();
                return DB::table('User as user')->where('user.id', $id)->where('user.id', '!=', (string) auth()->id())->whereNotExists(function ($roles): void {
                    $roles->selectRaw('1')->from('UserRole as link')->join('Role as role', 'role.id', '=', 'link.roleId')->whereColumn('link.userId', 'user.id')->whereIn(DB::raw('UPPER(role.name)'), ['ADMIN', 'SUPER_ADMIN']);
                })->exists();
            },
            function (string $id) use ($module, $definition): void {
                $query = $this->recordQuery($definition['table'], $id, $module === 'admin-users');
                if ($module === 'countries' && Schema::hasColumn($definition['table'], 'enabled')) {
                    $query->update(['enabled' => false]); $this->audit('ARCHIVE', $definition['table'], $id, $module, ['bulk' => true]);
                } elseif (in_array($module, ['packages', 'proxy-servers', 'coupon-codes', 'feature-manager', 'notifications', 'offers-campaigns'], true)) {
                    $column = in_array($module, ['packages', 'coupon-codes', 'notifications', 'offers-campaigns'], true) ? 'active' : 'enabled';
                    if (Schema::hasColumn($definition['table'], $column)) { $query->update([$column => false, ...($this->hasColumn($definition['table'], 'updatedAt') ? ['updatedAt' => now()] : [])]); $this->audit('ARCHIVE', $definition['table'], $id, $module, ['bulk' => true]); }
                    else { $query->delete(); $this->audit('DELETE', $definition['table'], $id, $module, ['bulk' => true]); }
                } else { $query->delete(); $this->audit('DELETE', $definition['table'], $id, $module, ['bulk' => true]); }
            });
        $deleted = $result['deleted']; $skipped = $result['skipped'];
        $archiveModules = ['countries', 'packages', 'proxy-servers', 'feature-manager', 'notifications', 'offers-campaigns', 'coupon-codes'];
        $verb = in_array($module, $archiveModules, true) ? 'archived/disabled' : 'deleted';
        return redirect()->route('admin.module', $module)->with('status', "Bulk action completed: {$deleted} {$verb}, {$skipped} skipped.");
    }

    public function bulkStatus(Request $request, string $module)
    {
        abort_unless(isset(self::MODULES[$module]), 404);
        $columns = ['countries' => 'enabled', 'locations' => 'enabled', 'proxy-servers' => 'enabled', 'packages' => 'active', 'feature-manager' => 'enabled', 'notifications' => 'active', 'offers-campaigns' => 'active', 'coupon-codes' => 'active'];
        abort_unless(isset($columns[$module]), 403, 'Bulk status changes are not supported for this module.');
        $ids = collect($request->input('ids', []))->filter(fn ($id) => is_string($id) && $id !== '')->unique()->values();
        abort_if($ids->isEmpty(), 422, 'Select at least one record.');
        $column = $columns[$module]; $table = self::MODULES[$module]['table']; $enabled = $request->boolean('enabled');
        $result = $this->bulkActions->status($ids->all(), function (string $id) use ($table, $column, $enabled, $module): bool {
            $changed = DB::table($table)->where('id', $id)->update([$column => $enabled, ...($this->hasColumn($table, 'updatedAt') ? ['updatedAt' => now()] : [])]);
            if ($changed === 0 && ! DB::table($table)->where('id', $id)->exists()) return false;
            $this->audit($enabled ? 'ENABLE' : 'DISABLE', $table, $id, $module, ['bulk' => true]);
            return true;
        });
        $changed = $result['changed']; $skipped = $result['skipped'];
        return redirect()->route('admin.module', $module)->with('status', "Bulk status update completed: {$changed} changed, {$skipped} skipped.");
    }

    public function duplicatePackage(string $id)
    {
        $source = DB::table('Package')->where('id', $id)->first();
        abort_unless($source, 404);
        $newId = (string) Str::uuid();
        $copy = collect((array) $source)->only([
            'name', 'description', 'monthlyPrice', 'yearlyPrice', 'currency', 'stripeProductId',
            'stripeMonthlyPriceId', 'stripeYearlyPriceId', 'bandwidthBytes', 'unlimitedBandwidth',
            'deviceLimit', 'displayOrder',
        ])->all();
        $copy['id'] = $newId;
        $copy['name'] = $source->name.' copy';
        $copy['slug'] = $source->slug.'-copy-'.substr(str_replace('-', '', $newId), 0, 8);
        $copy['active'] = false;
        $copy['popular'] = false;
        DB::transaction(function () use ($copy, $id, $newId): void {
            DB::table('Package')->insert($copy);
            foreach (['PackageFeature' => 'featureId', 'PackageLocation' => 'locationId', 'PackageServer' => 'serverId'] as $pivot => $relatedKey) {
                $rows = DB::table($pivot)->where('packageId', $id)->pluck($relatedKey)->all();
                if ($rows !== []) {
                    DB::table($pivot)->insert(array_map(fn (string $relatedId): array => ['packageId' => $newId, $relatedKey => $relatedId], $rows));
                }
            }
        });
        $this->audit('CREATE', 'Package', $newId, 'packages', ['duplicatedFrom' => $id]);
        return redirect()->route('admin.module', 'packages')->with('status', 'Package duplicated as an inactive package.');
    }

    public function setPackageActive(Request $request, string $id)
    {
        abort_unless(DB::table('Package')->where('id', $id)->exists(), 404);
        $active = $request->boolean('active');
        DB::table('Package')->where('id', $id)->update(['active' => $active]);
        $this->audit($active ? 'ACTIVATE' : 'DEACTIVATE', 'Package', $id, 'packages');
        return redirect()->route('admin.module', 'packages')->with('status', $active ? 'Package activated.' : 'Package deactivated.');
    }

    private function validatedPayload(Request $request, string $module, string $table, bool $updating = false): array
    {
        $fields = self::EDITABLE[$module];
        $rules = [];
        $requiredOnCreate = [
            'users' => ['email', 'password'],
            'admin-users' => ['email', 'password'],
            'locations' => ['name', 'city', 'code', 'countryId', 'regionId'],
            'countries' => ['code', 'name'],
            'regions' => ['name', 'countryId'],
            'proxy-servers' => ['identifier', 'name', 'hostname', 'port', 'protocol', 'locationId'],
            'packages' => ['name', 'slug', 'monthlyPrice', 'yearlyPrice'],
            'feature-manager' => ['key', 'name'],
            'notifications' => ['title', 'body'],
            'support-tickets' => ['customerEmail', 'subject'],
            'email-templates' => ['name', 'subject', 'htmlContent', 'textContent'],
            'roles-permissions' => ['name'],
            'offers-campaigns' => ['internalName', 'publicTitle', 'description', 'startsAt'],
            'coupon-codes' => ['name', 'code', 'discountValue', 'startsAt'],
            'appearance' => ['tokens'],
            'integrations' => ['key', 'value'],
            'general-settings' => ['key', 'value'],
            'vpn-settings' => ['key', 'value'],
            'email-smtp' => ['key', 'value'],
        ][$module] ?? [];
        foreach ($fields as $field) {
            $rules[$field] = (!$updating && in_array($field, $requiredOnCreate, true)) ? ['required'] : ['nullable'];
        }
        foreach (['port', 'capacity', 'displayOrder', 'monthlyPrice', 'yearlyPrice', 'bandwidthBytes', 'deviceLimit', 'discountValue', 'maxRedemptions', 'maxPerCustomer', 'cooldownMinutes', 'priority'] as $field) {
            if (isset($rules[$field])) $rules[$field][] = 'numeric';
        }
        foreach (['enabled', 'active', 'maintenance', 'dismissible', 'countdownEnabled', 'firstTimeOnly', 'published', 'unlimitedBandwidth', 'popular', 'bannerEnabled', 'autoPopupEnabled'] as $field) {
            if (isset($rules[$field])) $rules[$field][] = 'boolean';
        }
        foreach (['email', 'customerEmail'] as $field) {
            if (isset($rules[$field])) $rules[$field][] = 'email';
        }
        if ($module === 'countries') {
            $rules['code'][] = 'max:16';
            $rules['name'][] = 'max:191';
            $rules['flag'][] = 'nullable';
        }
        if ($module === 'regions') {
            $rules['name'][] = 'max:191';
            $rules['countryId'][] = 'exists:Country,id';
        }
        if ($module === 'popup-templates') $rules['configuration'][] = 'json';
        if ($module === 'users') $rules['email'] = ['required', 'email', 'max:191'];
        if ($module === 'users') $rules['password'] = [$updating ? 'nullable' : 'required', 'string', 'min:8', 'max:255', 'confirmed'];
        if ($module === 'admin-users') {
            $rules['email'] = ['required', 'email', 'max:191', $updating ? 'nullable' : 'unique:User,email'];
            $rules['name'] = ['required', 'string', 'max:191'];
            $rules['password'] = [$updating ? 'nullable' : 'required', 'string', 'min:8', 'max:255', 'confirmed'];
            $rules['roleId'] = [$updating ? 'nullable' : 'required', 'string', 'exists:Role,id'];
        }
        if ($module === 'countries') {
            $rules['flag'] = $request->hasFile('flag') ? ['nullable'] : ['nullable', 'string', 'max:2048'];
        }
        $data = $request->validate($rules);
        // MySQL requires a concrete display order for catalog records. The
        // admin form may legitimately leave this optional field blank, so
        // normalize an empty value before building the insert payload.
        if ($module === 'packages' && (($data['displayOrder'] ?? null) === null || $data['displayOrder'] === '')) {
            $data['displayOrder'] = 0;
        }
        $columns = Schema::getColumnListing($table);
        $payload = [];
        foreach ($fields as $field) {
            if (!array_key_exists($field, $data) || !in_array($field, $columns, true)) continue;
            if ($field === 'password') {
                if ($module !== 'proxy-servers' && $data[$field] !== null && $data[$field] !== '') $payload['passwordHash'] = password_hash((string) $data[$field], PASSWORD_BCRYPT);
                continue;
            }
            $value = $data[$field];
            if (in_array($field, ['packageIds', 'serverIds', 'billingCycles'], true) && is_string($value)) {
                $value = array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', $value) ?: []), static fn (string $item): bool => $item !== ''));
            }
            if (is_array($value)) $value = json_encode($value, JSON_UNESCAPED_SLASHES);
            if ($module === 'integrations' || $module === 'general-settings' || $module === 'appearance' || $module === 'vpn-settings' || $module === 'email-smtp') {
                if ($field === 'value' && preg_match('/secret|password|token|credential|apikey|privatekey/i', (string) ($data['key'] ?? ''))) {
                    $value = $this->encryptCredential((string) $value);
                }
                if ($field === 'value') $value = json_encode($value, JSON_UNESCAPED_SLASHES);
            }
            $payload[$field] = $value;
        }
        if ($module === 'proxy-servers' && array_key_exists('password', $data)) {
            unset($payload['password']);
            if ((string) $data['password'] !== '') $payload['passwordEncrypted'] = $this->encryptCredential((string) $data['password']);
        }
        if ($module === 'countries' && $request->hasFile('flag')) {
            $file = $request->file('flag');
            abort_unless($file->isValid(), 422, 'The country flag upload is invalid.');
            abort_unless(in_array(strtolower((string) $file->extension()), ['png', 'webp', 'svg'], true), 422, 'Country flags must be PNG, WebP or SVG files.');
            abort_unless((int) $file->getSize() <= 1024 * 1024, 422, 'Country flag files must be 1 MB or smaller.');
            $extension = strtolower((string) $file->extension());
            if ($extension === 'svg') {
                $svg = (string) file_get_contents($file->getRealPath());
                abort_if(preg_match('/<script|javascript:|on[a-z]+\s*=|<!ENTITY/i', $svg), 422, 'This SVG contains unsafe content.');
                $payload['flag'] = '/storage/'.$this->storeCountryFlagContents($svg, 'svg');
            } else {
                $payload['flag'] = '/storage/'.$file->store('countries', 'public');
            }
        } elseif ($module === 'countries' && $request->boolean('removeFlag')) {
            $payload['flag'] = null;
        }
        return $payload;
    }

    private function storeCountryFlagContents(string $contents, string $extension): string
    {
        $path = 'countries/'.Str::uuid().'.'.$extension;
        Storage::disk('public')->put($path, $contents);
        return $path;
    }

    private function syncLocationRelations(string $locationId, Request $request): void
    {
        if (! $request->hasAny(['packageIds', 'serverIds'])) return;
        [$packageIds, $serverIds] = $this->locationRelationIds($request);
        DB::transaction(function () use ($locationId, $packageIds, $serverIds): void {
            if ($packageIds !== null) {
                DB::table('PackageLocation')->where('locationId', $locationId)->delete();
                if ($packageIds !== []) DB::table('PackageLocation')->insert(array_map(fn (string $packageId): array => ['packageId' => $packageId, 'locationId' => $locationId], $packageIds));
            }
            if ($serverIds !== null) {
                DB::table('ProxyServer')->where('locationId', $locationId)->update(['locationId' => null]);
                if ($serverIds !== []) DB::table('ProxyServer')->whereIn('id', $serverIds)->update(['locationId' => $locationId]);
            }
        });
    }

    private function locationRelationIds(Request $request): array
    {
        $parse = static function (mixed $value): array {
            if (is_array($value)) return array_values(array_unique(array_filter(array_map('strval', $value))));
            return array_values(array_unique(array_filter(preg_split('/[\\s,]+/', trim((string) $value)) ?: [])));
        };
        $packageIds = $request->has('packageIds') ? $parse($request->input('packageIds')) : null;
        $serverIds = $request->has('serverIds') ? $parse($request->input('serverIds')) : null;
        if ($packageIds !== null) abort_unless(DB::table('Package')->whereIn('id', $packageIds)->count() === count($packageIds), 422, 'One or more package IDs are invalid.');
        if ($serverIds !== null) abort_unless(DB::table('ProxyServer')->whereIn('id', $serverIds)->count() === count($serverIds), 422, 'One or more proxy server IDs are invalid.');
        return [$packageIds, $serverIds];
    }

    private function setTimestamps(array &$payload, bool $creating, string $table): void
    {
        if ($creating && $this->hasColumn($table, 'createdAt')) $payload['createdAt'] = now();
        if ($this->hasColumn($table, 'updatedAt')) $payload['updatedAt'] = now();
    }

    private function hasColumn(string $table, string $column): bool
    {
        return Schema::hasColumn($table, $column);
    }

    private function recordQuery(string $table, string $id, bool $adminOnly = false)
    {
        $query = DB::table($table)->where($table === 'GlobalSetting' ? 'key' : 'id', $id);
        if ($adminOnly && $table === 'User') {
            $query->whereExists(function ($roles) use ($id): void {
                $roles->selectRaw('1')
                    ->from('UserRole as admin_link')
                    ->join('Role as admin_role', 'admin_role.id', '=', 'admin_link.roleId')
                    ->whereColumn('admin_link.userId', 'User.id')
                    ->whereIn('admin_role.name', ['ADMIN', 'SUPER_ADMIN']);
            });
        }
        return $query;
    }

    private function moduleQuery(string $module, string $table)
    {
        $query = DB::table($table);
        if ($table === 'GlobalSetting') {
            $prefixes = [
                'vpn-settings' => ['vpn', 'proxy'],
                'integrations' => ['stripe', 'chrome', 'integration'],
                'email-smtp' => ['mail', 'smtp', 'email'],
                'general-settings' => ['app', 'guest', 'default', 'support'],
            ][$module] ?? null;
            if ($prefixes !== null) {
                $query->where(function ($builder) use ($prefixes): void {
                    foreach ($prefixes as $prefix) {
                        $builder->orWhere('key', 'like', $prefix.'%');
                    }
                });
            }
        }
        if ($module === 'admin-users') {
            $query->whereExists(function ($roles): void {
                $roles->selectRaw('1')
                    ->from('UserRole as admin_link')
                    ->join('Role as admin_role', 'admin_role.id', '=', 'admin_link.roleId')
                    ->whereColumn('admin_link.userId', 'User.id')
                    ->whereIn(DB::raw('UPPER(admin_role.name)'), ['ADMIN', 'SUPER_ADMIN']);
            });
        }
        return $query;
    }

    private function ensureRoleAssignmentAllowed(?object $role): void
    {
        if (! $role) throw ValidationException::withMessages(['roleId' => 'Select a valid administrator role.']);
        if (strtoupper((string) $role->name) !== 'SUPER_ADMIN') return;
        $currentId = (string) auth()->id();
        $allowed = DB::table('UserRole as link')->join('Role as role', 'role.id', '=', 'link.roleId')->where('link.userId', $currentId)->whereRaw('UPPER(role.name) = ?', ['SUPER_ADMIN'])->exists();
        if (! $allowed) throw ValidationException::withMessages(['roleId' => 'Only a super administrator can assign the super administrator role.']);
    }

    private function diagnostics(): array
    {
        $started = microtime(true);
        try {
            DB::select('SELECT 1 AS connection_check');
            $database = ['status' => 'Healthy', 'detail' => 'MySQL connection verified', 'responseMs' => (int) round((microtime(true) - $started) * 1000)];
        } catch (\Throwable) {
            $database = ['status' => 'Offline', 'detail' => 'MySQL connection unavailable', 'responseMs' => null];
        }
        $serverCount = null;
        $activeCount = null;
        try {
            $serverCount = DB::table('ProxyServer')->count();
            $activeCount = DB::table('ProxyServer')->where('enabled', true)->where('maintenance', false)->count();
        } catch (\Throwable) {
            // Keep the page renderable when the database is degraded.
        }
        return [
            'database' => $database,
            'php' => PHP_VERSION,
            'environment' => app()->environment(),
            'stripe' => (bool) (config('services.veepro.stripe_secret') ?: config('services.veepro.stripe_test_secret') ?: config('services.veepro.stripe_live_secret')),
            'smtp' => (bool) config('mail.mailers.smtp.host'),
            'proxyServers' => $serverCount,
            'activeProxyServers' => $activeCount,
        ];
    }

    private function backupItems(): array
    {
        $directory = (string) config('services.veepro.backup_dir');
        if ($directory === '' || ! is_dir($directory)) return [];
        $items = [];
        foreach (glob(rtrim($directory, DIRECTORY_SEPARATOR).'/*.sql') ?: [] as $file) {
            $items[] = ['name' => basename($file), 'sizeBytes' => (int) filesize($file), 'createdAt' => date(DATE_ATOM, (int) filemtime($file))];
        }
        usort($items, fn (array $a, array $b): int => strcmp($b['createdAt'], $a['createdAt']));
        return $items;
    }

    private function encryptCredential(string $value): string
    {
        $secret = (string) config('services.veepro.proxy_credentials_key');
        abort_unless($secret !== '', 422, 'PROXY_CREDENTIALS_KEY is required to store credentials');
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($value, 'aes-256-gcm', hash('sha256', $secret, true), OPENSSL_RAW_DATA, $iv, $tag);
        abort_unless($ciphertext !== false, 500, 'Credential encryption failed');
        return base64_encode($iv).'.'.base64_encode($tag).'.'.base64_encode($ciphertext);
    }

    private function audit(string $action, string $entity, string $entityId, string $module, array $metadata = []): void
    {
        DB::table('AuditLog')->insert([
            'id' => (string) Str::uuid(),
            'userId' => auth()->id(),
            'action' => $action,
            'entity' => $entity,
            'entityId' => $entityId,
            'metadata' => json_encode(['module' => $module, ...$metadata], JSON_UNESCAPED_SLASHES),
            'createdAt' => now(),
        ]);
    }
}

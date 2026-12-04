<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Stripe\StripeClient;
use Symfony\Component\Process\Process;

class AdminController
{
    private const TABLES = [
        'users' => 'User', 'admin-users' => 'User', 'guest-accounts' => 'GuestAccount', 'devices' => 'Device',
        'subscriptions' => 'Subscription', 'payments' => 'Payment', 'invoices' => 'Invoice', 'refunds' => 'Refund',
        'proxy-servers' => 'ProxyServer', 'proxy-sessions' => 'ProxySession', 'server-health' => 'ServerHealth',
        'bandwidth-usage' => 'BandwidthUsage', 'usage-records' => 'UsageRecord', 'usage-quotas' => 'UsageQuota',
        'features' => 'Feature', 'notifications' => 'Notification', 'user-notifications' => 'UserNotification',
        'user-preferences' => 'UserPreference', 'feedback' => 'Feedback', 'campaigns' => 'Campaign',
        'campaign-events' => 'CampaignEvent', 'popup-templates' => 'PopupTemplate', 'coupons' => 'Coupon',
        'coupon-redemptions' => 'CouponRedemption', 'support-tickets' => 'SupportTicket', 'email-templates' => 'EmailTemplate',
        'email-delivery-logs' => 'EmailDeliveryLog', 'audit-logs' => 'AuditLog', 'login-attempts' => 'LoginAttempt',
        'background-jobs' => 'BackgroundJob', 'scheduled-jobs' => 'ScheduledJob', 'rate-limit-records' => 'RateLimitRecord',
        'stripe-webhook-events' => 'StripeWebhookEvent', 'countries' => 'Country', 'regions' => 'Region',
        'roles' => 'Role', 'permissions' => 'Permission',
    ];

    private const FIELDS = [
        'features' => ['key', 'name', 'enabled'],
        'notifications' => ['title', 'body', 'campaignId', 'couponCode', 'ctaLabel', 'targetAudience', 'expiresAt', 'scheduledAt'],
        'campaigns' => ['internalName', 'publicTitle', 'subtitle', 'description', 'imageUrl', 'lightBackgroundColor', 'darkBackgroundColor', 'lightTextColor', 'darkTextColor', 'icon', 'ctaLabel', 'packageId', 'couponCode', 'placement', 'trigger', 'audience', 'startsAt', 'endsAt', 'timezone', 'frequency', 'cooldownMinutes', 'dismissible', 'countdownEnabled', 'priority', 'active', 'popupTemplateId', 'bannerEnabled', 'autoPopupEnabled', 'bannerClickAction', 'bannerExternalUrl'],
        'popup-templates' => ['name', 'configuration', 'active', 'starterKey'],
        'coupons' => ['name', 'code', 'discountType', 'discountValue', 'currency', 'packageIds', 'billingCycles', 'startsAt', 'expiresAt', 'maxRedemptions', 'maxPerCustomer', 'firstTimeOnly', 'duration', 'active', 'stripeCouponId', 'stripePromotionCodeId'],
        'support-tickets' => ['customerEmail', 'subject', 'category', 'priority', 'status', 'assignedAdminId'],
        'email-templates' => ['name', 'subject', 'category', 'trigger', 'variables', 'htmlContent', 'textContent', 'defaultHtmlContent', 'defaultTextContent', 'defaultSubject', 'enabled', 'isSystem'],
        'roles' => ['name'], 'permissions' => ['name'],
        'proxy-servers' => ['identifier', 'name', 'hostname', 'ipAddress', 'port', 'protocol', 'username', 'password', 'capacity', 'enabled', 'maintenance', 'locationId'],
        'users' => ['email', 'name', 'phone'], 'admin-users' => ['email', 'name', 'phone'],
    ];

    public function index(Request $request, string $resource)
    {
        abort_unless(isset(self::TABLES[$resource]), 404);
        if ($resource === 'subscriptions') {
            return DB::table('Subscription as subscription')
                ->leftJoin('User as user', 'user.id', '=', 'subscription.userId')
                ->leftJoin('Package as package', 'package.id', '=', 'subscription.packageId')
                ->orderByDesc('subscription.createdAt')->limit(100)
                ->get(['subscription.*', 'user.email as userEmail', 'user.name as userName', 'package.name as packageName', 'package.monthlyPrice', 'package.currency']);
        }
        if ($resource === 'support-tickets') {
            $tickets = DB::table('SupportTicket')->orderByDesc('updatedAt')->limit(200)->get();
            $tickets->each(function (object $ticket): void {
                $ticket->messages = DB::table('TicketMessage')->where('ticketId', $ticket->id)->orderBy('createdAt')->get();
            });
            return $tickets;
        }
        if ($resource === 'audit-logs') {
            $query = DB::table('AuditLog')->orderByDesc('createdAt')->limit(200);
            if ($request->filled('action')) $query->where('action', 'like', '%'.trim((string) $request->query('action')).'%');
            if ($request->filled('module')) $query->where('entity', 'like', '%'.trim((string) $request->query('module')).'%');
            if ($request->filled('search')) $query->where(fn ($builder) => $builder->where('action', 'like', '%'.trim((string) $request->query('search')).'%')->orWhere('entity', 'like', '%'.trim((string) $request->query('search')).'%')->orWhere('entityId', 'like', '%'.trim((string) $request->query('search')).'%'));
            return $query->get();
        }
        if ($resource === 'email-delivery-logs') {
            return DB::table('EmailDeliveryLog')->when($request->filled('templateId'), fn ($query) => $query->where('templateId', $request->query('templateId')))->orderByDesc('createdAt')->limit(100)->get();
        }
        if ($resource === 'campaigns') {
            return DB::table('Campaign')->orderByDesc('priority')->orderByDesc('createdAt')->limit(500)->get();
        }
        if ($resource === 'popup-templates') {
            $rows = DB::table('PopupTemplate')->orderByDesc('active')->orderByDesc('updatedAt')->limit(500)->get();
            $campaignCounts = DB::table('Campaign')
                ->select('popupTemplateId', DB::raw('COUNT(*) as aggregate'))
                ->whereIn('popupTemplateId', $rows->pluck('id')->all())
                ->groupBy('popupTemplateId')
                ->pluck('aggregate', 'popupTemplateId');
            return $rows->map(function (object $row) use ($campaignCounts): object {
                $row->_count = (object) ['campaigns' => (int) ($campaignCounts[$row->id] ?? 0)];
                return $row;
            });
        }
        if ($resource === 'coupons') {
            return DB::table('Coupon')->orderByDesc('createdAt')->limit(500)->get();
        }
        $table = self::TABLES[$resource];
        $query = DB::table($table);
        if ($resource === 'admin-users') {
            $query->whereIn('id', function ($q): void {
                $q->select('link.userId')->from('UserRole as link')
                    ->join('Role as role', 'role.id', '=', 'link.roleId')
                    ->whereIn('role.name', ['ADMIN', 'SUPER_ADMIN']);
            });
        }
        if (in_array($resource, ['users', 'admin-users'], true)) {
            $search = trim((string) $request->query('search', ''));
            if ($search !== '') $query->where(fn ($builder) => $builder->where('email', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
            $page = max(1, (int) $request->query('page', 1));
            $limit = min(100, max(1, (int) $request->query('limit', 25)));
            $total = (clone $query)->count();
            $items = $query->orderByDesc('createdAt')->offset(($page - 1) * $limit)->limit($limit)->get(['id', 'email', 'name', 'phone', 'emailVerifiedAt', 'createdAt', 'updatedAt']);
            if ($resource === 'admin-users' && $items->isNotEmpty()) {
                $roles = DB::table('UserRole as link')->join('Role as role', 'role.id', '=', 'link.roleId')->whereIn('link.userId', $items->pluck('id'))->get(['link.userId', 'role.id', 'role.name'])->groupBy('userId');
                $items->each(function (object $item) use ($roles): void {
                    $item->userRoles = collect($roles->get($item->id, []))->map(fn (object $role): array => ['role' => ['id' => $role->id, 'name' => $role->name]])->values();
                });
            }
            return response()->json(['items' => $items, 'page' => $page, 'limit' => $limit, 'total' => $total, 'pages' => (int) ceil($total / $limit)]);
        }
        if ($resource === 'proxy-servers') {
            return DB::table('ProxyServer as server')
                ->leftJoin('Location as location', 'location.id', '=', 'server.locationId')
                ->leftJoin('Country as country', 'country.id', '=', 'location.countryId')
                ->orderBy('server.name')->limit(500)
                ->get(['server.id', 'server.identifier', 'server.name', 'server.hostname', 'server.ipAddress', 'server.port', 'server.protocol', 'server.capacity', 'server.enabled', 'server.maintenance', 'server.locationId', 'location.name as locationName', 'country.name as countryName', 'country.code as countryCode'])
                ->map(function (object $server): object {
                    $server->location = $server->locationId === null ? null : ['name' => $server->locationName, 'country' => ['name' => $server->countryName, 'code' => $server->countryCode]];
                    $server->health = DB::table('ServerHealth')->where('serverId', $server->id)->orderByDesc('checkedAt')->limit(1)->get(['status', 'latencyMs', 'checkedAt']);
                    unset($server->locationName, $server->countryName, $server->countryCode);
                    return $server;
                });
        }
        if ($resource === 'roles') {
            return DB::table('Role')->orderBy('name')->get()->map(function (object $role): object {
                $role->permissions = DB::table('RolePermission as link')->join('Permission as permission', 'permission.id', '=', 'link.permissionId')->where('link.roleId', $role->id)->get(['link.roleId', 'link.permissionId', 'permission.id as permissionId', 'permission.name as permissionName'])->map(fn (object $permission): array => ['roleId' => $permission->roleId, 'permissionId' => $permission->permissionId, 'permission' => ['id' => $permission->permissionId, 'name' => $permission->permissionName]])->values();
                $role->userCount = DB::table('UserRole')->where('roleId', $role->id)->count();
                return $role;
            });
        }
        return $query->limit(500)->get();
    }

    public function dashboard(Request $request)
    {
        $now = now(); $range = (string) $request->query('range', 'all'); $start = match ($range) {
            'today' => now()->startOfDay(), '7d' => now()->subDays(7), '30d' => now()->subDays(30), 'year' => now()->subYear(), default => now()->startOfYear()->subYears(10),
        };
        if ($range === 'custom' && $request->filled('from')) $start = now()->parse($request->query('from'))->startOfDay();
        $end = $range === 'custom' && $request->filled('to') ? now()->parse($request->query('to'))->endOfDay() : $now;
        $users = DB::table('User')->count();
        $guestUsers = DB::table('GuestAccount')->distinct('userId')->count('userId');
        $activeSubscriptions = DB::table('Subscription')->where('status', 'ACTIVE')->count();
        $premiumUsers = DB::table('Subscription')->whereIn('status', ['ACTIVE', 'TRIALING'])->distinct('userId')->count('userId');
        $payments = DB::table('Payment')->where('status', 'succeeded')->whereBetween('createdAt', [$start, $end])->sum('amount');
        $bandwidth = DB::table('BandwidthUsage')->whereBetween('periodStart', [$start, $end])->selectRaw('COALESCE(SUM(downloadBytes),0) as download, COALESCE(SUM(uploadBytes),0) as upload')->first();
        return response()->json([
            'users' => $users, 'registeredUsers' => max(0, $users - $guestUsers), 'guestUsers' => $guestUsers, 'premiumUsers' => $premiumUsers,
            'activeSubscriptions' => $activeSubscriptions, 'activeSessions' => DB::table('ProxySession')->where('status', 'CONNECTED')->count(),
            'servers' => ['total' => DB::table('ProxyServer')->count(), 'available' => DB::table('ProxyServer')->where('enabled', true)->where('maintenance', false)->count()],
            'revenue' => number_format((float) $payments, 2, '.', ''), 'bandwidthBytes' => ['download' => (string) ($bandwidth->download ?? 0), 'upload' => (string) ($bandwidth->upload ?? 0)],
            'openTickets' => DB::table('SupportTicket')->whereIn('status', ['OPEN', 'IN_PROGRESS'])->count(), 'range' => ['from' => $start->toISOString(), 'to' => $end->toISOString()],
        ]);
    }

    public function settings()
    {
        return DB::table('GlobalSetting')->orderBy('key')->get()->map(function ($row) {
            $decoded = json_decode((string) $row->value, true); $row->value = json_last_error() === JSON_ERROR_NONE ? $decoded : $row->value;
            if ($this->isSecretSetting((string) $row->key)) $row->value = '••••••••';
            return $row;
        });
    }

    public function saveSettingsBatch(Request $request)
    {
        $data = $request->validate(['settings' => ['required', 'array', 'min:1', 'max:100'], 'settings.*.key' => ['required', 'string', 'max:191'], 'settings.*.value' => ['present']]);
        $saved = [];
        DB::transaction(function () use ($data, &$saved): void {
            foreach ($data['settings'] as $setting) {
                $key = $setting['key'];
                if (preg_match('/secret|password|token|credential|apikey/i', $key) && ($setting['value'] === '••••••••' || $setting['value'] === '')) {
                    $saved[] = ['key' => $key, 'saved' => DB::table('GlobalSetting')->where('key', $key)->exists(), 'unchanged' => true];
                    continue;
                }
                $value = is_string($setting['value']) ? $setting['value'] : json_encode($setting['value'], JSON_UNESCAPED_SLASHES);
                if ($this->isSecretSetting($key)) $value = $this->encryptCredential((string) $value);
                DB::table('GlobalSetting')->updateOrInsert(['key' => $key], ['value' => json_encode($value, JSON_UNESCAPED_SLASHES), 'updatedAt' => now()]);
                $saved[] = ['key' => $key, 'saved' => true];
            }
        });
        return response()->json(['saved' => true, 'settings' => $saved]);
    }

    public function stripeTest(Request $request)
    {
        $mode = $request->input('mode') === 'live' ? 'live' : 'test';
        $envKey = $mode === 'live' ? 'STRIPE_LIVE_SECRET_KEY' : 'STRIPE_TEST_SECRET_KEY';
        $stored = DB::table('GlobalSetting')->where('key', $mode === 'live' ? 'Payments.liveSecretKey' : 'Payments.testSecretKey')->value('value');
        $stored = $stored === null ? null : (json_decode((string) $stored, true) ?? $stored);
        $secret = ($stored ? $this->decryptCredential((string) $stored) : null) ?: ($mode === 'live' ? config('services.veepro.stripe_live_secret') : config('services.veepro.stripe_test_secret')) ?: config('services.veepro.stripe_secret');
        if (!$secret) return response()->json(['message' => "Configure the {$mode} Stripe secret key first"], 422);
        if (!preg_match('/^sk_(test|live)_/', $secret)) return response()->json(['message' => 'Stripe secret key format is invalid'], 422);
        try {
            (new StripeClient($secret))->balance->retrieve();
            return response()->json(['connected' => true, 'mode' => $mode, 'testedAt' => now()->toISOString()]);
        } catch (\Throwable) {
            return response()->json(['message' => 'Stripe rejected the configured credentials'], 422);
        }
    }

    public function infrastructure()
    {
        $started = microtime(true); $database = ['status' => 'Offline', 'responseMs' => 0, 'detail' => 'Database check failed'];
        try { DB::select('SELECT 1 AS connection_check'); $database = ['status' => 'Healthy', 'responseMs' => (int) round((microtime(true) - $started) * 1000), 'detail' => 'MySQL connection verified']; } catch (\Throwable $e) { $database['detail'] = 'MySQL connection unavailable'; }
        return response()->json(['environment' => app()->environment(), 'apiVersion' => 'v1', 'phpVersion' => PHP_VERSION, 'database' => $database, 'credentials' => 'Server-side credentials are protected']);
    }

    public function serviceHealth()
    {
        $started = microtime(true); $databaseStatus = 'Offline'; $databaseDetail = 'MySQL connection unavailable';
        try { DB::select('SELECT 1 AS connection_check'); $databaseStatus = 'Healthy'; $databaseDetail = 'MySQL connection verified in '.(int) round((microtime(true) - $started) * 1000).'ms'; } catch (\Throwable) {}
        $servers = DB::table('ProxyServer')->count(); $activeServers = DB::table('ProxyServer')->where('enabled', true)->where('maintenance', false)->count();
        return response()->json(['services' => [
            ['service' => 'MySQL database', 'status' => $databaseStatus, 'detail' => $databaseDetail],
            ['service' => 'Backend API', 'status' => 'Healthy', 'detail' => 'API responding'],
            ['service' => 'Stripe integration', 'status' => config('services.veepro.stripe_secret') || config('services.veepro.stripe_test_secret') || config('services.veepro.stripe_live_secret') ? 'Configured' : 'Not Configured', 'detail' => 'Credentials are server-side'],
            ['service' => 'SMTP service', 'status' => config('mail.mailers.smtp.host') ? 'Configured' : 'Not Configured', 'detail' => config('mail.mailers.smtp.host') ? 'SMTP settings are configured' : 'SMTP host is not configured'],
            ['service' => 'Proxy servers', 'status' => $activeServers > 0 ? 'Configured' : ($servers > 0 ? 'Degraded' : 'Not Configured'), 'detail' => "{$activeServers} active of {$servers} configured servers"],
            ['service' => 'File storage', 'status' => config('services.veepro.backup_dir') ? 'Configured' : 'Not Configured', 'detail' => config('services.veepro.backup_dir') ? 'Backup storage directory is configured' : 'BACKUP_DIR is not configured'],
        ]]);
    }

    public function backups()
    {
        $directory = config('services.veepro.backup_dir');
        if (!$directory) return response()->json(['configured' => false, 'items' => [], 'message' => 'BACKUP_DIR is not configured on the server']);
        if (!is_dir($directory)) @mkdir($directory, 0750, true);
        $items = [];
        foreach (glob(rtrim($directory, DIRECTORY_SEPARATOR).'/*.sql') ?: [] as $file) {
            $items[] = ['name' => basename($file), 'sizeBytes' => (int) filesize($file), 'createdAt' => date(DATE_ATOM, (int) filemtime($file)), 'status' => 'Available'];
        }
        usort($items, fn (array $a, array $b): int => strcmp($b['createdAt'], $a['createdAt']));
        return response()->json(['configured' => true, 'items' => $items]);
    }

    public function createBackup()
    {
        $directory = config('services.veepro.backup_dir'); $db = config('database.connections.mysql');
        abort_unless($directory && is_array($db), 422, 'BACKUP_DIR and MySQL configuration are required for backups');
        if (!is_dir($directory)) @mkdir($directory, 0750, true);
        $name = 'veepro-'.now()->format('Y-m-d-His').'.sql'; $output = rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$name;
        $process = new Process(['mysqldump', '--host', (string) $db['host'], '--port', (string) ($db['port'] ?? 3306), '--user', (string) $db['username'], '--single-transaction', '--quick', '--result-file', $output, (string) $db['database']]);
        $process->setEnv(['MYSQL_PWD' => (string) ($db['password'] ?? ''), 'PATH' => getenv('PATH') ?: '/usr/local/bin:/usr/bin:/bin']); $process->setTimeout(300); $process->run();
        if (!$process->isSuccessful()) { @unlink($output); return response()->json(['message' => 'mysqldump failed; no backup was created'], 503); }
        return response()->json(['name' => $name, 'status' => 'Available'], 201);
    }

    public function deleteBackup(string $name)
    {
        $directory = config('services.veepro.backup_dir'); $safeName = basename($name);
        abort_unless($directory && $safeName === $name && str_ends_with($safeName, '.sql'), 422, 'Invalid backup name');
        $file = rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$safeName;
        abort_unless(is_file($file), 404, 'Backup not found');
        unlink($file);
        return response()->json(['ok' => true, 'name' => $safeName]);
    }

    public function feedbackIndex()
    {
        $items = DB::table('Feedback')->orderByDesc('createdAt')->limit(500)->get(); $total = $items->count();
        $positive = $items->where('sentiment', 'POSITIVE')->count();
        return response()->json(['items' => $items, 'summary' => ['total' => $total, 'positive' => $positive, 'negative' => $items->where('sentiment', 'NEGATIVE')->count(), 'reviewed' => $items->where('reviewed', true)->count(), 'resolved' => $items->where('resolved', true)->count(), 'satisfaction' => $total ? round($positive / $total * 100, 2) : 0]]);
    }

    public function updateFeedback(Request $request, string $id)
    {
        abort_unless(DB::table('Feedback')->where('id', $id)->exists(), 404);
        $data = $request->validate(['reviewed' => ['sometimes', 'boolean'], 'resolved' => ['sometimes', 'boolean']]);
        DB::table('Feedback')->where('id', $id)->update(array_merge($data, ['updatedAt' => now()]));
        return response()->json(DB::table('Feedback')->where('id', $id)->first());
    }

    public function saveSetting(Request $request)
    {
        $data = $request->validate(['key' => ['required', 'string', 'max:255'], 'value' => ['nullable']]);
        $existing = DB::table('GlobalSetting')->where('key', $data['key'])->exists();
        if ($this->isSecretSetting($data['key']) && (($data['value'] ?? null) === '••••••••' || ($data['value'] ?? null) === null)) return response()->json(['key' => $data['key'], 'saved' => $existing, 'unchanged' => true]);
        $value = is_string($data['value'] ?? null) ? $data['value'] : json_encode($data['value']);
        if ($this->isSecretSetting($data['key'])) $value = $this->encryptCredential((string) $value);
        DB::table('GlobalSetting')->updateOrInsert(['key' => $data['key']], ['value' => json_encode($value, JSON_UNESCAPED_SLASHES), 'updatedAt' => now()]);
        return response()->json(['key' => $data['key']]);
    }

    public function store(Request $request, string $resource)
    {
        abort_unless(isset(self::TABLES[$resource], self::FIELDS[$resource]), 404);
        if ($resource === 'coupons') return $this->createCoupon($request);
        if ($resource === 'roles') {
            $data = $request->validate(['name' => ['required', 'string', 'max:191']]);
            $name = trim($data['name']);
            abort_if(DB::table('Role')->where('name', $name)->exists(), 422, 'A role with this name already exists');
            $id = (string) Str::uuid();
            DB::table('Role')->insert(['id' => $id, 'name' => $name]);
            return response()->json(DB::table('Role')->where('id', $id)->first(), 201);
        }
        if ($resource === 'admin-users') {
            $data = $request->validate([
                'email' => ['required', 'email', 'max:191'],
                'name' => ['nullable', 'string', 'max:191'],
                'password' => ['required', 'string', 'min:8', 'max:255'],
                'roleName' => ['nullable', 'in:ADMIN,SUPER_ADMIN,admin,super_admin'],
            ]);
            $roleName = strtoupper((string) ($data['roleName'] ?? 'ADMIN'));
            $role = DB::table('Role')->where('name', $roleName)->first();
            abort_unless($role, 422, "Role {$roleName} is not configured");
            $user = DB::transaction(function () use ($data, $role): object {
                $id = (string) Str::uuid();
                DB::table('User')->insert([
                    'id' => $id, 'email' => strtolower($data['email']), 'name' => $data['name'] ?? null,
                    'passwordHash' => Hash::make($data['password']), 'emailVerifiedAt' => now(),
                    'createdAt' => now(), 'updatedAt' => now(),
                ]);
                DB::table('UserRole')->insert(['userId' => $id, 'roleId' => $role->id]);
                return DB::table('User')->where('id', $id)->first(['id', 'email', 'name', 'emailVerifiedAt', 'createdAt', 'updatedAt']);
            });
            return response()->json([...((array) $user), 'role' => $role->name], 201);
        }
        if ($resource === 'campaigns') $this->validateCampaignPayload($request);
        if ($resource === 'popup-templates') $this->validatePopupTemplatePayload($request);
        $required = [
            'features' => ['key', 'name'],
            'notifications' => ['title', 'body'],
            'campaigns' => ['internalName', 'publicTitle', 'description', 'startsAt'],
            'popup-templates' => ['name', 'configuration'],
            'support-tickets' => ['customerEmail', 'subject'],
            'email-templates' => ['name', 'subject', 'htmlContent', 'textContent'],
            'permissions' => ['name'],
            'proxy-servers' => ['identifier', 'name', 'hostname', 'port', 'protocol', 'locationId'],
        ][$resource] ?? [];
        if ($required !== []) {
            $request->validate(array_fill_keys($required, ['required']));
        }
        $fields = self::FIELDS[$resource]; $payload = $request->only($fields);
        if ($resource === 'users' || $resource === 'admin-users') {
            $request->validate(['email' => ['required', 'email'], 'name' => ['nullable', 'string', 'max:191'], 'password' => ['required', 'string', 'min:8']]);
            $payload['email'] = strtolower($payload['email']); $payload['passwordHash'] = Hash::make((string) $request->input('password')); unset($payload['password']);
        }
        if ($resource === 'proxy-servers') {
            $payload['passwordEncrypted'] = $this->encryptCredential((string) $request->input('password', ''));
            unset($payload['password']);
        }
        $id = (string) Str::uuid(); $payload['id'] = $id;
        foreach (['configuration', 'variables', 'packageIds', 'billingCycles'] as $jsonField) if (array_key_exists($jsonField, $payload) && is_array($payload[$jsonField])) $payload[$jsonField] = json_encode($payload[$jsonField]);
        $payload = array_merge($this->defaults($resource), $payload);
        // Notification has only createdAt in the preserved Prisma schema;
        // every other resource in this list has both timestamp columns.
        if (in_array($resource, ['campaigns', 'notifications', 'popup-templates', 'coupons', 'support-tickets', 'email-templates', 'users', 'admin-users'], true)) {
            $payload['createdAt'] = now();
            if ($resource !== 'notifications') $payload['updatedAt'] = now();
        }
        DB::transaction(function () use ($resource, $payload, $id): void {
            DB::table(self::TABLES[$resource])->insert($payload);
            if ($resource === 'notifications') {
                $userIds = DB::table('User')->pluck('id');
                if ($userIds->isNotEmpty()) DB::table('UserNotification')->insert($userIds->map(fn (string $userId): array => ['userId' => $userId, 'notificationId' => $id])->all());
            }
        });
        return response()->json(DB::table(self::TABLES[$resource])->where('id', $id)->first(), 201);
    }

    public function update(Request $request, string $resource, string $id)
    {
        abort_unless(isset(self::TABLES[$resource], self::FIELDS[$resource]), 404); abort_unless(DB::table(self::TABLES[$resource])->where('id', $id)->exists(), 404);
        if ($resource === 'coupons') return $this->updateCoupon($request, $id);
        if ($resource === 'campaigns') $this->validateCampaignPayload($request);
        if ($resource === 'popup-templates') $this->validatePopupTemplatePayload($request);
        if ($resource === 'roles') {
            $role = DB::table('Role')->where('id', $id)->first();
            abort_unless($role, 404);
            if (strtoupper((string) $role->name) === 'SUPER_ADMIN') return response()->json(['message' => 'The super administrator role is protected'], 422);
            $data = $request->validate(['name' => ['required', 'string', 'max:191']]);
            abort_if(DB::table('Role')->where('name', $data['name'])->where('id', '!=', $id)->exists(), 422, 'A role with this name already exists');
            DB::table('Role')->where('id', $id)->update(['name' => trim($data['name'])]);
            return response()->json(DB::table('Role')->where('id', $id)->first());
        }
        if ($resource === 'admin-users') {
            $existingRoles = DB::table('UserRole as link')->join('Role as role', 'role.id', '=', 'link.roleId')->where('link.userId', $id)->pluck('role.name')->map(fn ($name): string => strtoupper((string) $name));
            abort_unless($existingRoles->intersect(['ADMIN', 'SUPER_ADMIN'])->isNotEmpty(), 404, 'Administrator not found');
            $data = $request->validate(['name' => ['sometimes', 'nullable', 'string', 'max:191'], 'email' => ['sometimes', 'email', 'max:191'], 'password' => ['sometimes', 'nullable', 'string', 'min:8', 'max:255'], 'roleName' => ['sometimes', 'in:ADMIN,SUPER_ADMIN,admin,super_admin']]);
            $requestedRole = array_key_exists('roleName', $data) ? strtoupper((string) $data['roleName']) : null;
            if ($requestedRole === 'ADMIN' && $existingRoles->contains('SUPER_ADMIN') && DB::table('UserRole as link')->join('Role as role', 'role.id', '=', 'link.roleId')->where('role.name', 'SUPER_ADMIN')->count() <= 1) {
                return response()->json(['message' => 'The last super administrator cannot be demoted'], 422);
            }
            DB::transaction(function () use ($data, $id, $requestedRole): void {
                $updates = [];
                foreach (['name', 'email'] as $field) if (array_key_exists($field, $data)) $updates[$field] = $field === 'email' ? strtolower((string) $data[$field]) : $data[$field];
                if (! empty($data['password'])) $updates['passwordHash'] = Hash::make($data['password']);
                if ($updates) { $updates['updatedAt'] = now(); DB::table('User')->where('id', $id)->update($updates); }
                if ($requestedRole !== null) {
                    $role = DB::table('Role')->where('name', $requestedRole)->first();
                    abort_unless($role, 422, "Role {$requestedRole} is not configured");
                    DB::table('UserRole')->where('userId', $id)->delete();
                    DB::table('UserRole')->insert(['userId' => $id, 'roleId' => $role->id]);
                }
            });
            return response()->json(DB::table('User')->where('id', $id)->first(['id', 'email', 'name', 'emailVerifiedAt', 'createdAt', 'updatedAt']));
        }
        $payload = $request->only(self::FIELDS[$resource]);
        if ($resource === 'users' || $resource === 'admin-users') { if ($request->filled('password')) $payload['passwordHash'] = Hash::make((string) $request->input('password')); unset($payload['password']); }
        if ($resource === 'proxy-servers') {
            if ($request->filled('password')) $payload['passwordEncrypted'] = $this->encryptCredential((string) $request->input('password')); else unset($payload['passwordEncrypted']);
            unset($payload['password']);
        }
        foreach (['configuration', 'variables', 'packageIds', 'billingCycles'] as $jsonField) if (array_key_exists($jsonField, $payload) && is_array($payload[$jsonField])) $payload[$jsonField] = json_encode($payload[$jsonField]);
        if ($resource !== 'notifications' && in_array($resource, ['campaigns', 'popup-templates', 'coupons', 'support-tickets', 'email-templates', 'users', 'admin-users'], true)) $payload['updatedAt'] = now();
        DB::table(self::TABLES[$resource])->where('id', $id)->update($payload); return response()->json(DB::table(self::TABLES[$resource])->where('id', $id)->first());
    }

    public function destroy(string $resource, string $id)
    {
        abort_unless(isset(self::TABLES[$resource]), 404); abort_unless(DB::table(self::TABLES[$resource])->where('id', $id)->exists(), 404);
        if ($resource === 'email-templates' && DB::table('EmailTemplate')->where('id', $id)->where('isSystem', true)->exists()) return response()->json(['message' => 'System email templates cannot be deleted'], 422);
        if ($resource === 'roles') {
            $role = DB::table('Role')->where('id', $id)->first();
            abort_unless($role, 404);
            if (strtoupper((string) $role->name) === 'SUPER_ADMIN') return response()->json(['message' => 'The super administrator role is protected'], 422);
            if (DB::table('UserRole')->where('roleId', $id)->exists()) return response()->json(['message' => 'Roles assigned to administrators cannot be deleted'], 422);
        }
        if ($resource === 'admin-users') {
            $roles = DB::table('UserRole as link')->join('Role as role', 'role.id', '=', 'link.roleId')->where('link.userId', $id)->pluck('role.name')->map(fn ($name): string => strtoupper((string) $name));
            abort_unless($roles->intersect(['ADMIN', 'SUPER_ADMIN'])->isNotEmpty(), 404, 'Administrator not found');
            if ($roles->contains('SUPER_ADMIN') && DB::table('UserRole as link')->join('Role as role', 'role.id', '=', 'link.roleId')->where('role.name', 'SUPER_ADMIN')->count() <= 1) return response()->json(['message' => 'The last super administrator cannot be deleted'], 422);
            DB::transaction(function () use ($id): void {
                DB::table('UserRole')->where('userId', $id)->delete();
                DB::table('personal_access_tokens')->where('tokenable_type', User::class)->where('tokenable_id', $id)->delete();
                DB::table('User')->where('id', $id)->delete();
            });
            return response()->json(['id' => $id, 'deleted' => true]);
        }
        if ($resource === 'users' && DB::table('UserRole as link')->join('Role as role', 'role.id', '=', 'link.roleId')->where('link.userId', $id)->whereIn('role.name', ['ADMIN', 'SUPER_ADMIN'])->exists()) return response()->json(['message' => 'Administrator accounts must be managed from Admin Users'], 422);
        if ($resource === 'proxy-servers') {
            DB::table('ProxyServer')->where('id', $id)->update(['enabled' => false, 'maintenance' => true]);
            return response()->json(['id' => $id, 'enabled' => false, 'maintenance' => true]);
        }
        DB::table(self::TABLES[$resource])->where('id', $id)->delete();
        return response()->json(['id' => $id, 'deleted' => true]);
    }

    public function campaignAnalytics(string $id)
    {
        abort_unless(DB::table('Campaign')->where('id', $id)->exists(), 404);
        $events = DB::table('CampaignEvent')->where('campaignId', $id)->select('eventType', DB::raw('COUNT(*) as count'))->groupBy('eventType')->pluck('count', 'eventType');
        $purchases = (int) ($events['PURCHASED'] ?? 0);
        $impressions = (int) ($events['IMPRESSION'] ?? 0);
        $revenue = DB::table('CampaignEvent')->where('campaignId', $id)->where('eventType', 'PURCHASED')->get(['metadata'])->sum(function (object $event): float {
            $metadata = json_decode((string) $event->metadata, true);
            return is_array($metadata) && is_numeric($metadata['amount'] ?? null) ? (float) $metadata['amount'] : 0.0;
        });
        return response()->json(['campaignId' => $id, 'impressions' => $impressions, 'clicks' => (int) ($events['CLICK'] ?? 0), 'dismissals' => (int) ($events['DISMISSED'] ?? 0), 'checkoutStarts' => (int) ($events['CHECKOUT_STARTED'] ?? 0), 'successfulPurchases' => $purchases, 'attributedRevenue' => $revenue, 'conversionRate' => $impressions ? round($purchases / $impressions * 100, 2) : 0, 'events' => $events]);
    }

    public function toggle(string $resource, string $id, bool $active)
    {
        abort_unless(in_array($resource, ['campaigns', 'features', 'popup-templates'], true), 404);
        $table = self::TABLES[$resource];
        abort_unless(DB::table($table)->where('id', $id)->exists(), 404);
        DB::table($table)->where('id', $id)->update(['active' => $active]);
        return response()->json(DB::table($table)->where('id', $id)->first());
    }

    public function duplicate(string $resource, string $id)
    {
        abort_unless($resource === 'popup-templates', 404);
        $source = DB::table(self::TABLES[$resource])->where('id', $id)->first();
        abort_unless($source, 404);
        $newId = (string) Str::uuid(); $payload = (array) $source;
        unset($payload['id']); $payload['name'] = $source->name.' copy '.now()->format('YmdHis'); $payload['active'] = false; $payload['createdAt'] = now(); $payload['updatedAt'] = now();
        DB::table(self::TABLES[$resource])->insert(array_merge(['id' => $newId], $payload));
        return response()->json(DB::table(self::TABLES[$resource])->where('id', $newId)->first(), 201);
    }

    public function rolePermissions(Request $request, string $id)
    {
        $role = DB::table('Role')->where('id', $id)->first();
        abort_unless($role, 404);
        if (strtoupper((string) $role->name) === 'SUPER_ADMIN') return response()->json(['message' => 'The super administrator role has implicit full access'], 422);
        $data = $request->validate(['permissionIds' => ['required', 'array'], 'permissionIds.*' => ['string']]);
        DB::transaction(function () use ($id, $data): void {
            DB::table('RolePermission')->where('roleId', $id)->delete();
            foreach (array_unique($data['permissionIds']) as $permissionId) if (DB::table('Permission')->where('id', $permissionId)->exists()) DB::table('RolePermission')->insert(['roleId' => $id, 'permissionId' => $permissionId]);
        });
        $role->permissions = DB::table('RolePermission as link')->join('Permission as permission', 'permission.id', '=', 'link.permissionId')->where('link.roleId', $id)->get(['link.roleId', 'link.permissionId', 'permission.id as permissionId', 'permission.name as permissionName'])->map(fn (object $permission): array => ['roleId' => $permission->roleId, 'permissionId' => $permission->permissionId, 'permission' => ['id' => $permission->permissionId, 'name' => $permission->permissionName]])->values();
        return response()->json($role);
    }

    public function ticketMessages(Request $request, string $id)
    {
        abort_unless(DB::table('SupportTicket')->where('id', $id)->exists(), 404);
        $data = $request->validate(['body' => ['required', 'string', 'max:10000'], 'internal' => ['boolean']]);
        $messageId = (string) Str::uuid();
        DB::table('TicketMessage')->insert(['id' => $messageId, 'ticketId' => $id, 'authorEmail' => (string) ($request->user()->email ?? 'admin'), 'body' => $data['body'], 'internal' => (bool) ($data['internal'] ?? false), 'createdAt' => now()]);
        return response()->json(DB::table('TicketMessage')->where('id', $messageId)->first(), 201);
    }

    public function health()
    {
        DB::select('SELECT 1 AS connection_check');
        return response()->json(['status' => 'ok', 'database' => DB::getDatabaseName(), 'timestamp' => now()->toISOString()]);
    }

    public function usage()
    {
        $records = DB::table('BandwidthUsage')->orderByDesc('periodStart')->limit(100)->get();
        $totals = DB::table('BandwidthUsage')->selectRaw('COALESCE(SUM(downloadBytes),0) as downloadBytes, COALESCE(SUM(uploadBytes),0) as uploadBytes, COUNT(*) as records')->first();
        return response()->json(['records' => $records, 'totals' => ['downloadBytes' => (string) ($totals->downloadBytes ?? 0), 'uploadBytes' => (string) ($totals->uploadBytes ?? 0), 'records' => (int) ($totals->records ?? 0)]]);
    }

    public function changeAdminSubscription(Request $request, string $id)
    {
        $data = $request->validate(['packageSlug' => ['required', 'string'], 'billingCycle' => ['nullable', 'in:monthly,yearly']]);
        $subscription = DB::table('Subscription')->where('id', $id)->first();
        $package = DB::table('Package')->where('slug', $data['packageSlug'])->where('active', true)->first();
        abort_unless($subscription && $package, 422, 'Subscription or target package is unavailable');
        $secret = config('services.veepro.stripe_secret') ?: (app()->environment('production') ? config('services.veepro.stripe_live_secret') : config('services.veepro.stripe_test_secret'));
        abort_unless($secret && $subscription->stripeSubscriptionId, 422, 'Subscription is not linked to Stripe');
        $price = ($data['billingCycle'] ?? $subscription->billingCycle) === 'yearly' ? $package->stripeYearlyPriceId : $package->stripeMonthlyPriceId;
        abort_unless($price, 422, 'Target package has no Stripe price configured');
        try {
            $stripe = new StripeClient($secret); $remote = $stripe->subscriptions->retrieve($subscription->stripeSubscriptionId); $item = $remote->items->data[0] ?? null;
            abort_unless($item, 422, 'Stripe subscription has no billable item');
            $stripe->subscriptions->update($subscription->stripeSubscriptionId, ['items' => [['id' => $item->id, 'price' => $price]], 'proration_behavior' => 'create_prorations']);
        } catch (\Throwable) { return response()->json(['message' => 'Stripe rejected the subscription change'], 422); }
        DB::table('Subscription')->where('id', $id)->update(['packageId' => $package->id, 'billingCycle' => $data['billingCycle'] ?? $subscription->billingCycle, 'status' => 'ACTIVE', 'canceledAt' => null]);
        return response()->json(DB::table('Subscription')->where('id', $id)->first());
    }

    public function cancelAdminSubscription(Request $request, string $id)
    {
        $subscription = DB::table('Subscription')->where('id', $id)->first(); $secret = config('services.veepro.stripe_secret') ?: (app()->environment('production') ? config('services.veepro.stripe_live_secret') : config('services.veepro.stripe_test_secret'));
        abort_unless($subscription?->stripeSubscriptionId && $secret, 422, 'Subscription is not linked to Stripe');
        $immediately = (bool) $request->boolean('immediately');
        try { $stripe = new StripeClient($secret); $immediately ? $stripe->subscriptions->cancel($subscription->stripeSubscriptionId) : $stripe->subscriptions->update($subscription->stripeSubscriptionId, ['cancel_at_period_end' => true]); } catch (\Throwable) { return response()->json(['message' => 'Stripe rejected the cancellation'], 422); }
        DB::table('Subscription')->where('id', $id)->update(['status' => $immediately ? 'CANCELED' : $subscription->status, 'canceledAt' => $immediately ? now() : $subscription->canceledAt]);
        return response()->json(DB::table('Subscription')->where('id', $id)->first());
    }

    public function resumeAdminSubscription(string $id)
    {
        $subscription = DB::table('Subscription')->where('id', $id)->first(); $secret = config('services.veepro.stripe_secret') ?: (app()->environment('production') ? config('services.veepro.stripe_live_secret') : config('services.veepro.stripe_test_secret'));
        abort_unless($subscription?->stripeSubscriptionId && $secret, 422, 'Subscription is not linked to Stripe');
        try { (new StripeClient($secret))->subscriptions->update($subscription->stripeSubscriptionId, ['cancel_at_period_end' => false]); } catch (\Throwable) { return response()->json(['message' => 'Stripe rejected the resume request'], 422); }
        DB::table('Subscription')->where('id', $id)->update(['status' => 'ACTIVE', 'canceledAt' => null]);
        return response()->json(DB::table('Subscription')->where('id', $id)->first());
    }

    private function isSecretSetting(string $key): bool
    {
        return (bool) preg_match('/secret|password|credential|token|apikey|privatekey/i', $key);
    }

    private function validateCampaignPayload(Request $request): void
    {
        $start = $request->input('startsAt');
        try {
            $startsAt = now()->parse((string) $start);
        } catch (\Throwable) {
            abort(422, 'Campaign start date is invalid');
        }
        if ($request->filled('endsAt')) {
            try {
                $endsAt = now()->parse((string) $request->input('endsAt'));
            } catch (\Throwable) {
                abort(422, 'Campaign end date is invalid');
            }
            abort_if($endsAt->lte($startsAt), 422, 'Campaign end date must be after the start date');
        }
        foreach (['lightBackgroundColor', 'darkBackgroundColor', 'lightTextColor', 'darkTextColor'] as $field) {
            if ($request->filled($field) && ! preg_match('/^#[0-9a-f]{6}$/i', trim((string) $request->input($field)))) {
                abort(422, 'Campaign colors must be six-digit hex values');
            }
        }
        if ($request->filled('imageUrl') && strlen((string) $request->input('imageUrl')) > 8_000_000) {
            abort(422, 'Campaign image is too large');
        }
    }

    private function validatePopupTemplatePayload(Request $request): void
    {
        $configuration = $request->input('configuration');
        if (is_string($configuration)) {
            $configuration = json_decode($configuration, true);
        }
        if (! is_array($configuration) || array_is_list($configuration)) abort(422, 'Popup template configuration must be an object');
        if (strlen((string) json_encode($configuration)) > 250_000) abort(422, 'Popup template configuration is too large');
        if (array_key_exists('benefits', $configuration)) {
            abort_unless(is_array($configuration['benefits']) && collect($configuration['benefits'])->every(fn ($item): bool => is_string($item) && strlen($item) <= 180), 422, 'Popup benefits must be a list of short text values');
        }
        foreach (['lightBackground', 'darkBackground', 'lightText', 'darkText', 'buttonBackground', 'buttonText'] as $key) {
            $value = $configuration[$key] ?? null;
            if (is_string($value) && $value !== '' && ! preg_match('/^(#[0-9a-f]{6}|linear-gradient\([^;]{1,300}\))$/i', $value)) abort(422, 'Popup colors must be hex values or CSS linear gradients');
        }
    }

    private function encryptCredential(string $value): string
    {
        $secret = (string) config('services.veepro.proxy_credentials_key');
        abort_unless($secret !== '', 422, 'PROXY_CREDENTIALS_KEY is required to store credentials');
        $iv = random_bytes(12); $tag = ''; $ciphertext = openssl_encrypt($value, 'aes-256-gcm', hash('sha256', $secret, true), OPENSSL_RAW_DATA, $iv, $tag);
        abort_unless($ciphertext !== false, 500, 'Credential encryption failed');
        return base64_encode($iv).'.'.base64_encode($tag).'.'.base64_encode($ciphertext);
    }

    private function decryptCredential(string $value): ?string
    {
        if ($value === '') return null;
        $secret = (string) config('services.veepro.proxy_credentials_key');
        if ($secret === '') return null;
        $parts = explode('.', $value);
        if (count($parts) !== 3) return $value;
        [$iv, $tag, $ciphertext] = array_map('base64_decode', $parts);
        $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', hash('sha256', $secret, true), OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? null : $plain;
    }

    private function defaults(string $resource): array
    {
        return match ($resource) {
            'features' => ['enabled' => true], 'notifications' => ['targetAudience' => 'EVERYONE', 'createdAt' => now()], 'campaigns' => ['ctaLabel' => 'View offer', 'placement' => 'BANNER_AND_POPUP', 'trigger' => 'LAUNCH', 'audience' => 'EVERYONE', 'timezone' => 'UTC', 'frequency' => 'ONCE_PER_CAMPAIGN', 'cooldownMinutes' => 0, 'dismissible' => true, 'countdownEnabled' => false, 'priority' => 0, 'active' => false, 'bannerEnabled' => true, 'autoPopupEnabled' => true, 'bannerClickAction' => 'OPEN_POPUP_TEMPLATE'], 'popup-templates' => ['configuration' => '{}', 'active' => true], 'coupons' => ['discountType' => 'PERCENTAGE', 'currency' => 'USD', 'maxPerCustomer' => 1, 'firstTimeOnly' => false, 'duration' => 'ONCE', 'active' => true], 'support-tickets' => ['ticketNumber' => 'TKT-'.now()->format('YmdHis').'-'.strtoupper(Str::random(5)), 'category' => 'general', 'priority' => 'normal', 'status' => 'OPEN'], 'email-templates' => ['category' => 'account', 'trigger' => 'MANUAL', 'enabled' => true, 'isSystem' => false], 'proxy-servers' => ['enabled' => true, 'maintenance' => false], default => []
        };
    }

    private function createCoupon(Request $request)
    {
        $data = $this->validatedCoupon($request);
        $stripeCouponId = null;
        $stripePromotionCodeId = null;
        $secret = $this->stripeSecret();
        if ($secret) {
            try {
                $stripe = new StripeClient($secret);
                $remote = $data['discountType'] === 'FIXED'
                    ? $stripe->coupons->create(['name' => $data['name'], 'amount_off' => (int) round($data['discountValue'] * 100), 'currency' => strtolower($data['currency']), 'duration' => $data['duration'] === 'REPEATING' ? 'repeating' : 'once'])
                    : $stripe->coupons->create(['name' => $data['name'], 'percent_off' => $data['discountValue'], 'duration' => $data['duration'] === 'REPEATING' ? 'repeating' : 'once']);
                $promotion = $stripe->promotionCodes->create(['promotion' => ['type' => 'coupon', 'coupon' => $remote->id], 'code' => $data['code'], 'active' => $data['active']]);
                $stripeCouponId = $remote->id;
                $stripePromotionCodeId = $promotion->id;
            } catch (\Throwable) {
                return response()->json(['message' => 'Stripe rejected the coupon configuration; no local coupon was created'], 422);
            }
        }
        $id = (string) Str::uuid();
        DB::table('Coupon')->insert(array_merge($data, ['id' => $id, 'stripeCouponId' => $stripeCouponId, 'stripePromotionCodeId' => $stripePromotionCodeId, 'createdAt' => now(), 'updatedAt' => now()]));
        return response()->json(DB::table('Coupon')->where('id', $id)->first(), 201);
    }

    private function updateCoupon(Request $request, string $id)
    {
        $existing = DB::table('Coupon')->where('id', $id)->first();
        abort_unless($existing, 404);
        $data = $this->validatedCoupon($request);
        if ($request->has('active') && $existing->stripePromotionCodeId && ($secret = $this->stripeSecret())) {
            try { (new StripeClient($secret))->promotionCodes->update($existing->stripePromotionCodeId, ['active' => $data['active']]); }
            catch (\Throwable) { return response()->json(['message' => 'Stripe rejected the coupon activation change; coupon unchanged'], 422); }
        }
        DB::table('Coupon')->where('id', $id)->update(array_merge($data, ['updatedAt' => now()]));
        return response()->json(DB::table('Coupon')->where('id', $id)->first());
    }

    private function validatedCoupon(Request $request): array
    {
        $input = $request->validate(['name' => ['required', 'string', 'max:191'], 'code' => ['required', 'string', 'min:2', 'max:191'], 'discountType' => ['nullable', 'in:PERCENTAGE,FIXED'], 'discountValue' => ['required', 'numeric', 'gt:0'], 'currency' => ['nullable', 'string', 'size:3'], 'packageIds' => ['nullable', 'array'], 'packageIds.*' => ['string'], 'billingCycles' => ['nullable', 'array'], 'billingCycles.*' => ['in:monthly,yearly'], 'startsAt' => ['required', 'date'], 'expiresAt' => ['nullable', 'date'], 'maxRedemptions' => ['nullable', 'integer', 'min:1'], 'maxPerCustomer' => ['nullable', 'integer', 'min:1'], 'firstTimeOnly' => ['boolean'], 'duration' => ['nullable', 'in:ONCE,REPEATING'], 'active' => ['boolean']]);
        $value = (float) $input['discountValue'];
        $type = $input['discountType'] ?? 'PERCENTAGE';
        abort_if($type === 'PERCENTAGE' && $value > 100, 422, 'Percentage discount cannot exceed 100');
        abort_if($type === 'FIXED' && !preg_match('/^[A-Z]{3}$/i', (string) ($input['currency'] ?? 'USD')), 422, 'Fixed discounts require a valid currency code');
        $startsAt = now()->parse($input['startsAt']);
        $expiresAt = !empty($input['expiresAt']) ? now()->parse($input['expiresAt']) : null;
        abort_if($expiresAt && $expiresAt->lte($startsAt), 422, 'Coupon expiration must be after its start date');
        return ['name' => trim($input['name']), 'code' => strtoupper(trim($input['code'])), 'discountType' => $type, 'discountValue' => $value, 'currency' => strtoupper($input['currency'] ?? 'USD'), 'packageIds' => isset($input['packageIds']) ? json_encode(array_values(array_unique($input['packageIds']))) : null, 'billingCycles' => isset($input['billingCycles']) ? json_encode(array_values(array_unique($input['billingCycles']))) : null, 'startsAt' => $startsAt, 'expiresAt' => $expiresAt, 'maxRedemptions' => $input['maxRedemptions'] ?? null, 'maxPerCustomer' => $input['maxPerCustomer'] ?? 1, 'firstTimeOnly' => (bool) ($input['firstTimeOnly'] ?? false), 'duration' => $input['duration'] ?? 'ONCE', 'active' => (bool) ($input['active'] ?? true)];
    }

    private function stripeSecret(): ?string
    {
        return config('services.veepro.stripe_secret') ?: (app()->environment('production') ? config('services.veepro.stripe_live_secret') : config('services.veepro.stripe_test_secret'));
    }
}

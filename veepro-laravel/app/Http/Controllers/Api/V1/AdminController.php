<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminController
{
    private const TABLES = ['users' => 'User', 'admin-users' => 'User', 'subscriptions' => 'Subscription', 'payments' => 'Payment', 'proxy-servers' => 'ProxyServer', 'features' => 'Feature', 'notifications' => 'Notification', 'feedback' => 'Feedback', 'campaigns' => 'Campaign', 'popup-templates' => 'PopupTemplate', 'coupons' => 'Coupon', 'support-tickets' => 'SupportTicket', 'email-templates' => 'EmailTemplate', 'email-delivery-logs' => 'EmailDeliveryLog', 'audit-logs' => 'AuditLog', 'roles' => 'Role', 'permissions' => 'Permission'];

    private const FIELDS = [
        'features' => ['key', 'name', 'enabled'],
        'notifications' => ['title', 'body', 'campaignId', 'couponCode', 'ctaLabel', 'targetAudience', 'expiresAt', 'scheduledAt'],
        'campaigns' => ['internalName', 'publicTitle', 'subtitle', 'description', 'imageUrl', 'lightBackgroundColor', 'darkBackgroundColor', 'lightTextColor', 'darkTextColor', 'icon', 'ctaLabel', 'packageId', 'couponCode', 'placement', 'trigger', 'audience', 'startsAt', 'endsAt', 'timezone', 'frequency', 'cooldownMinutes', 'dismissible', 'countdownEnabled', 'priority', 'active', 'popupTemplateId', 'bannerEnabled', 'autoPopupEnabled', 'bannerClickAction', 'bannerExternalUrl'],
        'popup-templates' => ['name', 'configuration', 'active', 'starterKey'],
        'coupons' => ['name', 'code', 'discountType', 'discountValue', 'currency', 'packageIds', 'billingCycles', 'startsAt', 'expiresAt', 'maxRedemptions', 'maxPerCustomer', 'firstTimeOnly', 'duration', 'active', 'stripeCouponId', 'stripePromotionCodeId'],
        'support-tickets' => ['customerEmail', 'subject', 'category', 'priority', 'status', 'assignedAdminId'],
        'email-templates' => ['name', 'subject', 'category', 'trigger', 'variables', 'htmlContent', 'textContent', 'defaultHtmlContent', 'defaultTextContent', 'defaultSubject', 'enabled', 'isSystem'],
        'roles' => ['name'], 'permissions' => ['name'],
        'proxy-servers' => ['identifier', 'name', 'hostname', 'ipAddress', 'port', 'protocol', 'username', 'passwordEncrypted', 'capacity', 'enabled', 'maintenance', 'locationId'],
        'users' => ['email', 'name', 'phone'], 'admin-users' => ['email', 'name', 'phone'],
    ];

    public function index(string $resource)
    {
        abort_unless(isset(self::TABLES[$resource]), 404);
        $table = self::TABLES[$resource];
        $query = DB::table($table);
        if ($resource === 'admin-users') $query->whereIn('id', fn ($q) => $q->select('userId')->from('UserRole'));
        return $query->limit(500)->get();
    }

    public function dashboard()
    {
        $counts = [];
        foreach (['User', 'Subscription', 'Payment', 'ProxyServer', 'SupportTicket'] as $table) $counts[strtolower($table)] = DB::table($table)->count();
        return response()->json(['counts' => $counts]);
    }

    public function settings()
    {
        return DB::table('GlobalSetting')->orderBy('key')->get()->map(function ($row) { if (preg_match('/secret|password|token|credential|apikey/i', (string) $row->key)) $row->value = null; return $row; });
    }

    public function saveSetting(Request $request)
    {
        $data = $request->validate(['key' => ['required', 'string', 'max:255'], 'value' => ['nullable']]);
        DB::table('GlobalSetting')->updateOrInsert(['key' => $data['key']], ['value' => is_string($data['value'] ?? null) ? $data['value'] : json_encode($data['value']), 'updatedAt' => now()]);
        return response()->json(['key' => $data['key']]);
    }

    public function store(Request $request, string $resource)
    {
        abort_unless(isset(self::TABLES[$resource], self::FIELDS[$resource]), 404);
        $fields = self::FIELDS[$resource]; $payload = $request->only($fields);
        if ($resource === 'users' || $resource === 'admin-users') {
            $request->validate(['email' => ['required', 'email'], 'name' => ['nullable', 'string', 'max:191'], 'password' => ['required', 'string', 'min:8']]);
            $payload['email'] = strtolower($payload['email']); $payload['passwordHash'] = Hash::make((string) $request->input('password')); unset($payload['password']);
        }
        $id = (string) Str::uuid(); $payload['id'] = $id;
        foreach (['configuration', 'variables', 'packageIds', 'billingCycles'] as $jsonField) if (array_key_exists($jsonField, $payload) && is_array($payload[$jsonField])) $payload[$jsonField] = json_encode($payload[$jsonField]);
        $payload = array_merge($this->defaults($resource), $payload);
        if (in_array($resource, ['campaigns', 'notifications', 'popup-templates', 'coupons', 'support-tickets', 'email-templates', 'users', 'admin-users'], true)) { $payload['createdAt'] = now(); $payload['updatedAt'] = now(); }
        DB::table(self::TABLES[$resource])->insert($payload);
        return response()->json(DB::table(self::TABLES[$resource])->where('id', $id)->first(), 201);
    }

    public function update(Request $request, string $resource, string $id)
    {
        abort_unless(isset(self::TABLES[$resource], self::FIELDS[$resource]), 404); abort_unless(DB::table(self::TABLES[$resource])->where('id', $id)->exists(), 404);
        $payload = $request->only(self::FIELDS[$resource]);
        if ($resource === 'users' || $resource === 'admin-users') { if ($request->filled('password')) $payload['passwordHash'] = Hash::make((string) $request->input('password')); unset($payload['password']); }
        foreach (['configuration', 'variables', 'packageIds', 'billingCycles'] as $jsonField) if (array_key_exists($jsonField, $payload) && is_array($payload[$jsonField])) $payload[$jsonField] = json_encode($payload[$jsonField]);
        if (in_array($resource, ['campaigns', 'notifications', 'popup-templates', 'coupons', 'support-tickets', 'email-templates', 'users', 'admin-users'], true)) $payload['updatedAt'] = now();
        DB::table(self::TABLES[$resource])->where('id', $id)->update($payload); return response()->json(DB::table(self::TABLES[$resource])->where('id', $id)->first());
    }

    public function destroy(string $resource, string $id)
    {
        abort_unless(isset(self::TABLES[$resource]), 404); abort_unless(DB::table(self::TABLES[$resource])->where('id', $id)->exists(), 404);
        if (in_array($resource, ['campaigns', 'features'], true)) DB::table(self::TABLES[$resource])->where('id', $id)->update(['active' => false]); else DB::table(self::TABLES[$resource])->where('id', $id)->delete();
        return response()->json(['id' => $id, 'deleted' => true]);
    }

    public function campaignAnalytics(string $id)
    {
        abort_unless(DB::table('Campaign')->where('id', $id)->exists(), 404);
        $events = DB::table('CampaignEvent')->where('campaignId', $id)->select('eventType', DB::raw('COUNT(*) as count'))->groupBy('eventType')->pluck('count', 'eventType');
        return response()->json(['campaignId' => $id, 'impressions' => (int) ($events['IMPRESSION'] ?? 0), 'clicks' => (int) ($events['CLICK'] ?? 0), 'dismissals' => (int) ($events['DISMISSED'] ?? 0), 'checkoutStarts' => (int) ($events['CHECKOUT_STARTED'] ?? 0), 'events' => $events]);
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
        abort_unless(DB::table('Role')->where('id', $id)->exists(), 404);
        $data = $request->validate(['permissionIds' => ['required', 'array'], 'permissionIds.*' => ['string']]);
        DB::transaction(function () use ($id, $data): void {
            DB::table('RolePermission')->where('roleId', $id)->delete();
            foreach (array_unique($data['permissionIds']) as $permissionId) if (DB::table('Permission')->where('id', $permissionId)->exists()) DB::table('RolePermission')->insert(['roleId' => $id, 'permissionId' => $permissionId]);
        });
        return response()->json(DB::table('RolePermission as link')->join('Permission as permission', 'permission.id', '=', 'link.permissionId')->where('link.roleId', $id)->get(['permission.id', 'permission.name']));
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
        return response()->json(['bandwidthBytes' => (string) DB::table('BandwidthUsage')->sum(DB::raw('COALESCE(downloadBytes,0)+COALESCE(uploadBytes,0)')), 'proxySessions' => DB::table('ProxySession')->count(), 'users' => DB::table('User')->count()]);
    }

    private function defaults(string $resource): array
    {
        return match ($resource) {
            'features' => ['enabled' => true], 'notifications' => ['targetAudience' => 'EVERYONE', 'createdAt' => now()], 'campaigns' => ['ctaLabel' => 'View offer', 'placement' => 'BANNER_AND_POPUP', 'trigger' => 'LAUNCH', 'audience' => 'EVERYONE', 'timezone' => 'UTC', 'frequency' => 'ONCE_PER_CAMPAIGN', 'cooldownMinutes' => 0, 'dismissible' => true, 'countdownEnabled' => false, 'priority' => 0, 'active' => false, 'bannerEnabled' => true, 'autoPopupEnabled' => true, 'bannerClickAction' => 'OPEN_POPUP_TEMPLATE'], 'popup-templates' => ['configuration' => '{}', 'active' => true], 'coupons' => ['discountType' => 'PERCENTAGE', 'currency' => 'USD', 'maxPerCustomer' => 1, 'firstTimeOnly' => false, 'duration' => 'ONCE', 'active' => true], 'support-tickets' => ['ticketNumber' => 'TKT-'.now()->format('YmdHis').'-'.strtoupper(Str::random(5)), 'category' => 'general', 'priority' => 'normal', 'status' => 'OPEN'], 'email-templates' => ['category' => 'account', 'trigger' => 'MANUAL', 'enabled' => true, 'isSystem' => false], 'proxy-servers' => ['enabled' => true, 'maintenance' => false], default => []
        };
    }
}

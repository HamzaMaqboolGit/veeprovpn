<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConfigController
{
    public function getPublic()
    {
        $values = [];
        $updatedAt = null;
        foreach (DB::table('GlobalSetting')->where(function ($query): void {
            $query->whereIn('key', ['applicationName', 'maintenanceMode', 'maintenanceMessage', 'minimumSupportedVersion', 'appearance', 'supportEmail', 'supportUrl', 'chromeWebStoreUrl', 'extensionManifestName', 'extensionManifestShortName', 'extensionManifestDescription'])
                ->orWhere('key', 'like', 'Appearance.%');
        })->get() as $row) {
            $decoded = json_decode((string) $row->value, true);
            $values[$row->key] = json_last_error() === JSON_ERROR_NONE ? $decoded : $row->value;
            $updatedAt = $updatedAt ?: $row->updatedAt;
        }
        $appearance = is_array($values['appearance'] ?? null) ? $values['appearance'] : [];
        foreach ($values as $key => $value) if (str_starts_with($key, 'Appearance.')) $appearance[substr($key, 10)] = $value;
        $appearanceRecord = DB::table('AppearanceSetting')->where('published', true)->orderByDesc('updatedAt')->first();
        if ($appearanceRecord) {
            $publishedTokens = json_decode((string) $appearanceRecord->tokens, true);
            if (is_array($publishedTokens)) $appearance = array_merge($appearance, $publishedTokens);
            $updatedAt = $appearanceRecord->updatedAt ?: $updatedAt;
        }
        $chromeWebStoreUrl = is_string($values['chromeWebStoreUrl'] ?? null) ? trim($values['chromeWebStoreUrl']) : '';
        if ($chromeWebStoreUrl !== '' && ! in_array(strtolower((string) parse_url($chromeWebStoreUrl, PHP_URL_SCHEME)), ['http', 'https'], true)) $chromeWebStoreUrl = null;
        return response()->json([
            'applicationName' => is_string($values['applicationName'] ?? null) ? $values['applicationName'] : (is_string($appearance['applicationName'] ?? null) ? $appearance['applicationName'] : 'VEEPRO'),
            'apiEnvironment' => app()->environment(),
            'maintenanceMode' => ($values['maintenanceMode'] ?? false) === true || ($appearance['maintenanceMode'] ?? false) === true,
            'maintenanceMessage' => is_string($values['maintenanceMessage'] ?? null) ? $values['maintenanceMessage'] : null,
            'minimumSupportedVersion' => is_string($values['minimumSupportedVersion'] ?? null) ? $values['minimumSupportedVersion'] : null,
            'manifest' => ['name' => trim((string) ($values['extensionManifestName'] ?? '')) ?: 'VEEPRO VPN', 'shortName' => trim((string) ($values['extensionManifestShortName'] ?? '')) ?: 'VEEPRO', 'description' => trim((string) ($values['extensionManifestDescription'] ?? '')) ?: 'A simple and intuitive browser proxy with one-click connections, location selection and data usage tracking.'],
            'supportEmail' => is_string($values['supportEmail'] ?? null) ? $values['supportEmail'] : null,
            'supportUrl' => is_string($values['supportUrl'] ?? null) ? $values['supportUrl'] : null,
            'tagline' => is_string($appearance['tagline'] ?? null) ? $appearance['tagline'] : (is_string($appearance['applicationTagline'] ?? null) ? $appearance['applicationTagline'] : null),
            'lightLogoUrl' => is_string($appearance['lightLogoUrl'] ?? null) ? $appearance['lightLogoUrl'] : (is_string($appearance['logoUrl'] ?? null) ? $appearance['logoUrl'] : null),
            'darkLogoUrl' => is_string($appearance['darkLogoUrl'] ?? null) ? $appearance['darkLogoUrl'] : (is_string($appearance['lightLogoUrl'] ?? null) ? $appearance['lightLogoUrl'] : null),
            'brandingVersion' => $updatedAt ? (string) $updatedAt : 'default',
            'chromeWebStoreUrl' => $chromeWebStoreUrl ?: null,
            'feedbackEnabled' => ($appearance['feedbackEnabled'] ?? true) !== false && ($appearance['feedbackEnabled'] ?? true) !== 'false',
            'feedbackCycle' => $updatedAt ? (string) $updatedAt : 'default',
            'appearance' => $appearance,
        ]);
    }

    public function features() { return DB::table('Feature')->where('enabled', true)->orderBy('name')->get(); }

    public function campaigns(Request $request)
    {
        $now = now();
        $audiences = array_values(array_filter(array_map(fn ($value) => strtoupper(trim($value)), explode(',', (string) $request->query('audience', '')))));
        $query = DB::table('Campaign')->where('active', true)->where('startsAt', '<=', $now)->where(fn ($q) => $q->whereNull('endsAt')->orWhere('endsAt', '>', $now));
        if ($audiences !== []) $query->whereIn('audience', array_values(array_unique(array_merge(['EVERYONE'], $audiences))));
        if ($request->filled('trigger')) $query->whereIn('trigger', ['ALL', strtoupper((string) $request->query('trigger'))]);
        $campaigns = $query->orderByDesc('priority')->orderByDesc('startsAt')->limit(5)->get();
        $packageIds = $campaigns->pluck('packageId')->filter()->unique()->values();
        $packages = $packageIds->isEmpty() ? collect() : DB::table('Package')->whereIn('id', $packageIds)->get(['id', 'name', 'slug', 'monthlyPrice', 'yearlyPrice', 'currency'])->keyBy('id');
        $couponCodes = $campaigns->pluck('couponCode')->filter()->unique()->values();
        $coupons = $couponCodes->isEmpty() ? collect() : DB::table('Coupon')->whereIn('code', $couponCodes)->get(['code', 'discountType', 'discountValue', 'currency'])->keyBy('code');
        $popupIds = $campaigns->pluck('popupTemplateId')->filter()->unique()->values();
        $popups = $popupIds->isEmpty() ? collect() : DB::table('PopupTemplate')->whereIn('id', $popupIds)->get(['id', 'name', 'configuration', 'active'])->keyBy('id');
        $firstName = optional($request->user())->name ? explode(' ', trim((string) $request->user()->name))[0] : '';
        $result = $campaigns->map(function ($campaign) use ($packages, $coupons, $popups, $firstName): array {
            $item = (array) $campaign;
            if (strtolower((string) ($item['lightBackgroundColor'] ?? '')) === '#1b304d' && strtolower((string) ($item['lightTextColor'] ?? '')) === '#14243a') $item['lightBackgroundColor'] = '#eaf2ff';
            $package = $campaign->packageId ? $packages->get($campaign->packageId) : null;
            $coupon = $campaign->couponCode ? $coupons->get($campaign->couponCode) : null;
            $original = (float) ($package->monthlyPrice ?? 0); $discount = (float) ($coupon->discountValue ?? 0); $percentage = ($coupon->discountType ?? null) === 'PERCENTAGE' ? $discount : ($original > 0 ? ($discount / $original) * 100 : 0);
            $popup = $campaign->popupTemplateId ? $popups->get($campaign->popupTemplateId) : null;
            $popupConfiguration = $popup ? json_decode((string) $popup->configuration, true) : null;
            $item['popupTemplate'] = $popup ? ['id' => $popup->id, 'name' => $popup->name, 'configuration' => json_last_error() === JSON_ERROR_NONE ? $popupConfiguration : $popup->configuration, 'active' => (bool) $popup->active] : null;
            $item['user'] = ['name' => $firstName]; $item['packageName'] = $package->name ?? ''; $item['packageSlug'] = $package->slug ?? ''; $item['originalPrice'] = $original ? number_format($original, 2, '.', '') : ''; $item['discountedPrice'] = number_format(($coupon->discountType ?? null) === 'PERCENTAGE' ? $original * (1 - $discount / 100) : max(0, $original - $discount), 2, '.', ''); $item['discountPercentage'] = $percentage ? (string) round($percentage) : ''; $item['currency'] = $coupon->currency ?? $package->currency ?? 'USD';
            return $item;
        });
        if (!$request->filled('installationId') || $result->isEmpty()) return response()->json($result->values());
        $events = DB::table('CampaignEvent')->where('installationId', trim((string) $request->query('installationId')))->whereIn('campaignId', $result->pluck('id'))->whereIn('eventType', ['IMPRESSION', 'CLICK', 'DISMISSED'])->orderByDesc('createdAt')->get(['campaignId', 'eventType', 'createdAt']);
        $latest = []; $dismissed = [];
        foreach ($events as $event) { $latest[$event->campaignId] ??= $event->createdAt; if ($event->eventType === 'DISMISSED') $dismissed[$event->campaignId] = true; }
        return response()->json($result->filter(function (array $campaign) use ($latest, $dismissed, $now): bool {
            if (!isset($latest[$campaign['id']])) return true;
            $frequency = strtoupper((string) ($campaign['frequency'] ?? 'ONCE_PER_CAMPAIGN')); if (in_array($frequency, ['ONCE', 'ONCE_PER_CAMPAIGN'], true)) return !isset($dismissed[$campaign['id']]);
            $elapsed = $now->timestamp - strtotime((string) $latest[$campaign['id']]); if (str_contains($frequency, 'DAY')) return $elapsed >= 86400; if (str_contains($frequency, 'WEEK')) return $elapsed >= 604800; return (int) ($campaign['cooldownMinutes'] ?? 0) <= 0 || $elapsed >= ((int) $campaign['cooldownMinutes'] * 60);
        })->values());
    }

    public function notifications(Request $request)
    {
        $audiences = array_values(array_filter(array_map(fn ($value) => strtoupper(trim($value)), explode(',', (string) $request->query('audience', '')))));
        $rows = DB::table('Notification as notification')->leftJoin('Campaign as campaign', 'campaign.id', '=', 'notification.campaignId')->leftJoin('PopupTemplate as popup', 'popup.id', '=', 'campaign.popupTemplateId')
            ->where(fn ($query) => $query->whereNull('notification.scheduledAt')->orWhere('notification.scheduledAt', '<=', now()))
            ->where(fn ($query) => $query->whereNull('notification.expiresAt')->orWhere('notification.expiresAt', '>', now()))
            ->when($audiences !== [], fn ($query) => $query->whereIn('notification.targetAudience', array_values(array_unique(array_merge(['EVERYONE'], $audiences)))))
            ->orderByDesc('notification.createdAt')->limit(50)->get(['notification.id', 'notification.title', 'notification.body', 'notification.campaignId', 'notification.couponCode', 'notification.ctaLabel', 'notification.targetAudience', 'notification.expiresAt', 'notification.scheduledAt', 'notification.createdAt', 'campaign.publicTitle as campaignPublicTitle', 'campaign.description as campaignDescription', 'campaign.imageUrl as campaignImageUrl', 'campaign.couponCode as campaignCouponCode', 'campaign.ctaLabel as campaignCtaLabel', 'popup.id as popupId', 'popup.name as popupName', 'popup.configuration as popupConfiguration', 'popup.active as popupActive']);
        return response()->json($rows->map(function ($row): array {
            $item = (array) $row;
            $configuration = json_decode((string) $row->popupConfiguration, true);
            $item['campaign'] = $row->campaignId ? ['id' => $row->campaignId, 'publicTitle' => $row->campaignPublicTitle, 'description' => $row->campaignDescription, 'imageUrl' => $row->campaignImageUrl, 'couponCode' => $row->campaignCouponCode, 'ctaLabel' => $row->campaignCtaLabel, 'popupTemplate' => $row->popupId ? ['id' => $row->popupId, 'name' => $row->popupName, 'configuration' => json_last_error() === JSON_ERROR_NONE ? $configuration : $row->popupConfiguration, 'active' => (bool) $row->popupActive] : null] : null;
            foreach (['campaignPublicTitle', 'campaignDescription', 'campaignImageUrl', 'campaignCouponCode', 'campaignCtaLabel', 'popupId', 'popupName', 'popupConfiguration', 'popupActive'] as $key) unset($item[$key]);
            return $item;
        }));
    }

    public function feedback(Request $request)
    {
        $sentiment = strtoupper(trim((string) $request->input('sentiment', '')));
        $category = trim((string) $request->input('category', '')) ?: null;
        if (!in_array($sentiment, ['POSITIVE', 'NEGATIVE'], true) || ($sentiment === 'NEGATIVE' && $category && !in_array($category, ['Slow connection', 'Unable to connect', 'Location unavailable', 'Extension issue', 'Other'], true))) return response()->json(['recorded' => false]);
        $id = (string) Str::uuid();
        $message = substr(trim((string) $request->input('message', '')), 0, 2000);
        $installationId = substr(trim((string) $request->input('installationId', '')), 0, 255) ?: null;
        DB::table('Feedback')->insert(['id' => $id, 'userId' => optional($request->user())->id, 'sentiment' => $sentiment, 'category' => $category, 'message' => $message ?: null, 'installationId' => $installationId, 'reviewed' => false, 'resolved' => false, 'createdAt' => now(), 'updatedAt' => now()]);
        return response()->json(['recorded' => true, 'feedback' => ['id' => $id, 'sentiment' => $sentiment, 'createdAt' => now()]], 201);
    }

    public function supportTicket(Request $request)
    {
        $data = $request->validate(['customerEmail' => ['required', 'email'], 'subject' => ['required', 'string', 'max:255'], 'message' => ['required', 'string', 'max:10000'], 'category' => ['nullable', 'string', 'max:80'], 'installationId' => ['nullable', 'string', 'max:255']]);
        $ticketId = (string) Str::uuid(); $messageId = (string) Str::uuid();
        DB::transaction(function () use ($data, $ticketId, $messageId): void {
            DB::table('SupportTicket')->insert(['id' => $ticketId, 'ticketNumber' => 'TKT-'.now()->format('YmdHis').'-'.strtoupper(Str::random(5)), 'customerEmail' => strtolower($data['customerEmail']), 'subject' => trim($data['subject']), 'category' => $data['category'] ?? 'support', 'priority' => 'normal', 'status' => 'OPEN', 'createdAt' => now(), 'updatedAt' => now()]);
            DB::table('TicketMessage')->insert(['id' => $messageId, 'ticketId' => $ticketId, 'authorEmail' => strtolower($data['customerEmail']), 'body' => $data['message'].(!empty($data['installationId']) ? "\n\nInstallation ID: ".$data['installationId'] : ''), 'internal' => false, 'createdAt' => now()]);
        });
        $ticket = DB::table('SupportTicket')->where('id', $ticketId)->first();
        $ticket->messages = [DB::table('TicketMessage')->where('id', $messageId)->first()];
        return response()->json($ticket, 201);
    }

    public function campaignEvent(Request $request)
    {
        $campaignId = trim((string) $request->input('campaignId', ''));
        $eventType = strtoupper(trim((string) $request->input('eventType', '')));
        $supportedEvents = ['IMPRESSION', 'CLICK', 'DISMISSED', 'CHECKOUT_STARTED'];
        if ($campaignId === '' || !in_array($eventType, $supportedEvents, true) || !DB::table('Campaign')->where('id', $campaignId)->exists()) return response()->json(['recorded' => false]);
        $installationId = substr(trim((string) $request->input('installationId', '')), 0, 255) ?: null;
        $metadata = $request->input('metadata');
        DB::table('CampaignEvent')->insert(['id' => (string) Str::uuid(), 'campaignId' => $campaignId, 'userId' => optional($request->user())->id, 'installationId' => $installationId, 'eventType' => $eventType, 'metadata' => is_array($metadata) ? json_encode($metadata) : null, 'createdAt' => now()]);
        if ($eventType === 'DISMISSED') {
            $campaign = DB::table('Campaign')->where('id', $campaignId)->first(['id', 'publicTitle', 'description', 'imageUrl', 'couponCode', 'ctaLabel', 'endsAt']);
            if ($campaign && !DB::table('Notification')->where('campaignId', $campaign->id)->where('title', 'Offer: '.$campaign->publicTitle)->exists()) DB::table('Notification')->insert(['id' => (string) Str::uuid(), 'title' => 'Offer: '.$campaign->publicTitle, 'body' => 'You can reopen this offer anytime from notifications.', 'campaignId' => $campaign->id, 'couponCode' => $campaign->couponCode, 'ctaLabel' => 'Open offer', 'targetAudience' => 'EVERYONE', 'expiresAt' => $campaign->endsAt, 'createdAt' => now()]);
        }
        return response()->json(['recorded' => true]);
    }
}

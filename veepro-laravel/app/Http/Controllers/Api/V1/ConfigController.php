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
        foreach (DB::table('GlobalSetting')->whereIn('key', ['applicationName', 'maintenanceMode', 'maintenanceMessage', 'minimumSupportedVersion', 'supportEmail', 'supportUrl'])->get() as $row) $values[$row->key] = json_decode((string) $row->value, true);
        return response()->json(['applicationName' => is_string($values['applicationName'] ?? null) ? $values['applicationName'] : 'VEEPRO', 'apiEnvironment' => app()->environment(), 'maintenanceMode' => (bool) ($values['maintenanceMode'] ?? false), 'maintenanceMessage' => $values['maintenanceMessage'] ?? null, 'minimumSupportedVersion' => $values['minimumSupportedVersion'] ?? null, 'supportEmail' => $values['supportEmail'] ?? null, 'supportUrl' => $values['supportUrl'] ?? null, 'feedbackEnabled' => true, 'appearance' => []]);
    }

    public function features() { return DB::table('Feature')->where('enabled', true)->orderBy('name')->get(); }

    public function campaigns()
    {
        $now = now();
        return DB::table('Campaign')->where('active', true)->where('startsAt', '<=', $now)
            ->where(fn ($query) => $query->whereNull('endsAt')->orWhere('endsAt', '>=', $now))
            ->orderByDesc('priority')->get();
    }

    public function notifications(Request $request) { return DB::table('Notification')->where(function ($query): void { $query->whereNull('scheduledAt')->orWhere('scheduledAt', '<=', now()); })->where(function ($query): void { $query->whereNull('expiresAt')->orWhere('expiresAt', '>', now()); })->when($request->query('audience'), fn ($query, $audience) => $query->whereIn('targetAudience', ['EVERYONE', strtoupper((string) $audience)]))->orderByDesc('createdAt')->limit(50)->get(); }

    public function feedback(Request $request)
    {
        $data = $request->validate(['sentiment' => ['required', 'in:POSITIVE,NEGATIVE'], 'category' => ['nullable', 'string', 'max:120'], 'message' => ['nullable', 'string', 'max:2000'], 'installationId' => ['nullable', 'string', 'max:255']]);
        $id = (string) Str::uuid();
        DB::table('Feedback')->insert(['id' => $id, 'sentiment' => $data['sentiment'], 'category' => $data['category'] ?? null, 'message' => $data['message'] ?? null, 'installationId' => $data['installationId'] ?? null, 'reviewed' => false, 'resolved' => false, 'createdAt' => now(), 'updatedAt' => now()]);
        return response()->json(['recorded' => true, 'feedback' => ['id' => $id, 'sentiment' => $data['sentiment'], 'createdAt' => now()]], 201);
    }

    public function supportTicket(Request $request)
    {
        $data = $request->validate(['customerEmail' => ['required', 'email'], 'subject' => ['required', 'string', 'max:255'], 'message' => ['required', 'string', 'max:10000'], 'category' => ['nullable', 'string', 'max:80'], 'installationId' => ['nullable', 'string', 'max:255']]);
        $ticketId = (string) Str::uuid(); $messageId = (string) Str::uuid();
        DB::transaction(function () use ($data, $ticketId, $messageId): void {
            DB::table('SupportTicket')->insert(['id' => $ticketId, 'ticketNumber' => 'TKT-'.now()->format('YmdHis').'-'.strtoupper(Str::random(5)), 'customerEmail' => strtolower($data['customerEmail']), 'subject' => trim($data['subject']), 'category' => $data['category'] ?? 'support', 'priority' => 'normal', 'status' => 'OPEN', 'createdAt' => now(), 'updatedAt' => now()]);
            DB::table('TicketMessage')->insert(['id' => $messageId, 'ticketId' => $ticketId, 'authorEmail' => strtolower($data['customerEmail']), 'body' => $data['message'].(!empty($data['installationId']) ? "\n\nInstallation ID: ".$data['installationId'] : ''), 'internal' => false, 'createdAt' => now()]);
        });
        return response()->json(DB::table('SupportTicket')->where('id', $ticketId)->first(), 201);
    }

    public function campaignEvent(Request $request)
    {
        $data = $request->validate(['campaignId' => ['required', 'string'], 'eventType' => ['required', 'in:IMPRESSION,CLICK,DISMISSED,CHECKOUT_STARTED'], 'installationId' => ['nullable', 'string', 'max:255'], 'metadata' => ['nullable', 'array']]);
        if (!DB::table('Campaign')->where('id', $data['campaignId'])->exists()) return response()->json(['recorded' => false]);
        DB::table('CampaignEvent')->insert(['id' => (string) Str::uuid(), 'campaignId' => $data['campaignId'], 'installationId' => $data['installationId'] ?? null, 'eventType' => $data['eventType'], 'metadata' => isset($data['metadata']) ? json_encode($data['metadata']) : null, 'createdAt' => now()]);
        return response()->json(['recorded' => true]);
    }
}

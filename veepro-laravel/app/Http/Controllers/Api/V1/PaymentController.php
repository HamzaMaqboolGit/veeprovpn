<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use UnexpectedValueException;

class PaymentController
{
    public function checkout(Request $request)
    {
        $data = $request->validate(['packageSlug' => ['required', 'string'], 'billingCycle' => ['nullable', 'in:monthly,yearly'], 'couponCode' => ['nullable', 'string'], 'campaignId' => ['nullable', 'string'], 'installationId' => ['nullable', 'string']]);
        $package = DB::table('Package')->where('slug', trim($data['packageSlug']))->where('active', true)->first();
        if (!$package) return response()->json(['message' => 'Package is not available'], 422);
        $cycle = $data['billingCycle'] ?? 'monthly';
        $price = $cycle === 'yearly' ? $package->stripeYearlyPriceId : $package->stripeMonthlyPriceId;
        if (!$price) return response()->json(['message' => 'This package has no Stripe price configured'], 503);
        $stripe = $this->client();
        if (!$stripe) return response()->json(['message' => 'Stripe is not configured'], 503);
        $discounts = [];
        $couponId = null;
        if (trim((string) ($data['couponCode'] ?? '')) !== '') {
            $coupon = DB::table('Coupon')->where('code', strtoupper(trim($data['couponCode'])))->where('active', true)->where('startsAt', '<=', now())->where(fn ($query) => $query->whereNull('expiresAt')->orWhere('expiresAt', '>', now()))->first();
            if (!$coupon) return response()->json(['message' => 'Coupon is expired or invalid'], 422);
            $packageIds = $this->jsonList($coupon->packageIds ?? null);
            if ($packageIds !== [] && !in_array($package->id, $packageIds, true)) return response()->json(['message' => 'Coupon is not valid for this package'], 422);
            $billingCycles = $this->jsonList($coupon->billingCycles ?? null);
            if ($billingCycles !== [] && !in_array($cycle, $billingCycles, true)) return response()->json(['message' => 'Coupon is not valid for this billing cycle'], 422);
            if ($coupon->maxRedemptions !== null && DB::table('CouponRedemption')->where('couponId', $coupon->id)->count() >= (int) $coupon->maxRedemptions) return response()->json(['message' => 'Coupon redemption limit reached'], 422);
            if (DB::table('CouponRedemption')->where('couponId', $coupon->id)->where('userId', $request->user()->id)->count() >= (int) ($coupon->maxPerCustomer ?? 1)) return response()->json(['message' => 'Coupon has already been redeemed for this account'], 422);
            if ((bool) $coupon->firstTimeOnly && DB::table('Payment')->where('userId', $request->user()->id)->where('status', 'succeeded')->exists()) return response()->json(['message' => 'This coupon is available to first-time customers only'], 422);
            if (!$coupon->stripePromotionCodeId) return response()->json(['message' => 'Coupon is not linked to Stripe'], 503);
            $couponId = $coupon->id;
            $discounts = [['promotion_code' => $coupon->stripePromotionCodeId]];
        }
        $session = $stripe->checkout->sessions->create(['mode' => 'subscription', 'customer_email' => $request->user()->email, 'line_items' => [['price' => $price, 'quantity' => 1]], 'discounts' => $discounts, 'success_url' => config('services.veepro.stripe_success_url') ?: config('app.url').'/?checkout=success', 'cancel_url' => config('services.veepro.stripe_cancel_url') ?: config('app.url').'/?checkout=cancelled', 'metadata' => array_filter(['userId' => $request->user()->id, 'packageSlug' => $package->slug, 'billingCycle' => $cycle, 'couponId' => $couponId, 'campaignId' => $data['campaignId'] ?? null, 'installationId' => $data['installationId'] ?? null])]);
        return response()->json(['url' => $session->url]);
    }

    public function webhook(Request $request)
    {
        $secret = $this->secret();
        $signing = config('services.veepro.stripe_webhook_secret');
        if (!$secret || !$signing) return response()->json(['message' => 'Stripe webhook is not configured'], 503);
        try { $event = \Stripe\Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $signing); }
        catch (UnexpectedValueException|SignatureVerificationException) { return response()->json(['message' => 'Invalid Stripe webhook signature'], 400); }
        $result = DB::transaction(function () use ($event): array {
            // Stripe may retry or deliver the same event concurrently. Lock
            // the idempotency row for the whole local write sequence so only
            // one request can apply subscription/coupon/campaign effects.
            // The unique eventId constraint makes this safe when two first
            // deliveries arrive at the same instant; the losing insert is
            // ignored and then observes the row locked below.
            DB::table('StripeWebhookEvent')->insertOrIgnore([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'eventId' => $event->id,
                'type' => $event->type,
                'payload' => json_encode($event->toArray()),
                'receivedAt' => now(),
            ]);
            $existing = DB::table('StripeWebhookEvent')
                ->where('eventId', $event->id)
                ->lockForUpdate()
                ->first();
            if ($existing?->processedAt) return ['received' => true, 'duplicate' => true];

            // Refresh an unprocessed row so a retried delivery retains the
            // latest verified payload without creating another event row.
            DB::table('StripeWebhookEvent')->where('eventId', $event->id)->update([
                'type' => $event->type,
                'payload' => json_encode($event->toArray()),
                'receivedAt' => now(),
            ]);

            if ($event->type === 'checkout.session.completed') $this->completeCheckout($event->data->object);
            if (in_array($event->type, ['customer.subscription.deleted', 'customer.subscription.updated'], true)) $this->syncSubscription($event->data->object);
            DB::table('StripeWebhookEvent')->where('eventId', $event->id)->update(['processedAt' => now()]);
            return ['received' => true];
        });

        return response()->json($result);
    }

    private function completeCheckout(object $session): void
    {
        $userId = $session->metadata->userId ?? null; $slug = $session->metadata->packageSlug ?? null;
        $package = $slug ? DB::table('Package')->where('slug', $slug)->first() : null;
        $subscriptionId = is_string($session->subscription ?? null) ? $session->subscription : ($session->subscription->id ?? null);
        if ($userId && $package && $subscriptionId) {
            $values = ['packageId' => $package->id, 'billingCycle' => ($session->metadata->billingCycle ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly', 'stripeSubscriptionId' => $subscriptionId, 'stripeCustomerId' => is_string($session->customer ?? null) ? $session->customer : ($session->customer->id ?? null), 'status' => 'ACTIVE', 'canceledAt' => null];
            $current = DB::table('Subscription')->where('userId', $userId)->whereIn('status', ['ACTIVE', 'TRIALING'])->orderByDesc('createdAt')->first();
            if ($current) DB::table('Subscription')->where('id', $current->id)->update($values); else DB::table('Subscription')->insert(array_merge(['id' => (string) \Illuminate\Support\Str::uuid(), 'userId' => $userId, 'createdAt' => now()], $values));
        }

        $couponId = $session->metadata->couponId ?? null;
        if ($couponId && DB::table('Coupon')->where('id', $couponId)->exists()) {
            DB::table('CouponRedemption')->insertOrIgnore([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'couponId' => $couponId,
                'userId' => $userId,
                'installationId' => $session->metadata->installationId ?? null,
                'stripeCheckoutSessionId' => $session->id ?? null,
                'redeemedAt' => now(),
            ]);
        }

        $campaignId = $session->metadata->campaignId ?? null;
        $checkoutSessionId = (string) ($session->id ?? '');
        $alreadyRecorded = $checkoutSessionId !== '' && DB::table('CampaignEvent')
            ->where('campaignId', $campaignId)
            ->where('eventType', 'PURCHASED')
            ->whereJsonContains('metadata->checkoutSessionId', $checkoutSessionId)
            ->exists();
        if ($campaignId && !$alreadyRecorded && DB::table('Campaign')->where('id', $campaignId)->exists()) {
            DB::table('CampaignEvent')->insert([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'campaignId' => $campaignId,
                'userId' => $userId,
                'installationId' => $session->metadata->installationId ?? null,
                'eventType' => 'PURCHASED',
                'metadata' => json_encode([
                    'amount' => isset($session->amount_total) ? ((float) $session->amount_total / 100) : 0,
                    'currency' => $session->currency ?? null,
                    'checkoutSessionId' => $checkoutSessionId ?: null,
                ], JSON_UNESCAPED_SLASHES),
                'createdAt' => now(),
            ]);
        }
    }

    private function syncSubscription(object $remote): void
    {
        $status = ['trialing' => 'TRIALING', 'active' => 'ACTIVE', 'past_due' => 'PAST_DUE', 'canceled' => 'CANCELED'][$remote->status] ?? 'EXPIRED';
        DB::table('Subscription')->where('stripeSubscriptionId', $remote->id)->update(['status' => $status, 'canceledAt' => $status === 'CANCELED' ? now() : null]);
    }

    private function client(): ?StripeClient { $secret = $this->secret(); return $secret ? new StripeClient($secret) : null; }
    private function secret(): ?string { return config('services.veepro.stripe_secret') ?: (app()->environment('production') ? config('services.veepro.stripe_live_secret') : config('services.veepro.stripe_test_secret')); }
    private function jsonList(mixed $value): array
    {
        if (is_array($value)) return array_values(array_filter($value, 'is_string'));
        if (!is_string($value) || trim($value) === '') return [];
        $decoded = json_decode($value, true);
        return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
    }
}

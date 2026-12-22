<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ManualPayment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\BillingService;
use App\Services\PricingCatalog;
use App\Services\StripeBillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    public function plans(StripeBillingService $stripe)
    {
        return response()->json(['data' => Plan::where('is_active', true)->where('is_public', true)->orderBy('sort_order')->get()->map(function ($plan) use ($stripe) {
            $data = $plan->only(['id', 'name', 'slug', 'description', 'currency', 'monthly_price', 'yearly_price', 'link_limit', 'tracking_limit', 'features', 'is_default']);

            return $data + ['comparison_features' => PricingCatalog::decorate($plan->comparison_features), 'checkout_monthly' => $stripe->purchasable($plan, 'month'), 'checkout_yearly' => $stripe->purchasable($plan, 'year')];
        })]);
    }

    public function show(Request $request, BillingService $billing, StripeBillingService $stripe)
    {
        $user = $request->user();

        return response()->json(['data' => [
            'plan' => $billing->plan($user), 'subscription' => $billing->current($user)?->makeHidden(['notes']),
            'history' => Subscription::where('user_id', $user->id)->with('plan')->latest('id')->limit(30)->get()->makeHidden(['notes']),
            'payments' => ManualPayment::whereHas('subscription', fn ($q) => $q->where('user_id', $user->id))->latest('id')->limit(30)->get()->makeHidden(['notes', 'recorded_by']),
            'renewal_available' => $stripe->enabled() && $billing->renewable($user) !== null,
            'pending_checkout' => $this->pendingCheckout($user, $billing, $stripe),
            'links_used' => $user->links()->count(), 'stripe_enabled' => $stripe->enabled(), 'portal_available' => $stripe->enabled() && filled($user->stripe_customer_id),
        ]]);
    }

    public function checkout(Request $request, StripeBillingService $stripe)
    {
        $data = $request->validate(['plan_id' => 'required|exists:plans,id', 'interval' => 'required|in:month,year']);
        $lock = Cache::lock('stripe-checkout:'.$request->user()->id, 120);
        abort_unless($lock->get(), 409, 'A checkout request is already in progress.');
        try {
            $plan = Plan::findOrFail($data['plan_id']);

            return response()->json(['data' => ['url' => $stripe->checkout($request->user(), $plan, $data['interval']), 'tracking' => ['value' => ($data['interval'] === 'month' ? $plan->monthly_price : $plan->yearly_price) / 100, 'currency' => $plan->currency]]]);
        } finally {
            $lock->release();
        }
    }

    /** Lets a customer who started a checkout and left it stay on the free plan without further reminders. */
    public function dismissCheckout(Request $request, BillingService $billing)
    {
        // A paid checkout is kept: it is the customer's purchase record.
        if ($billing->current($request->user()) === null) {
            DB::table('billing_checkouts')->where('user_id', $request->user()->id)->delete();
        }

        return response()->json(['data' => null]);
    }

    /** The plan a customer chose and went to pay for, when no subscription followed within the last 30 days. */
    private function pendingCheckout($user, BillingService $billing, StripeBillingService $stripe): ?array
    {
        $checkout = DB::table('billing_checkouts')->where('user_id', $user->id)->first();
        if (! $checkout || ! $stripe->enabled() || $billing->current($user) !== null) {
            return null;
        }
        $started = Carbon::parse($checkout->expires_at)->subMinutes(31);
        if ($started->lt(now()->subDays(30)) || Subscription::where('user_id', $user->id)->where('created_at', '>=', $started)->exists()) {
            return null;
        }
        $plan = Plan::where('is_active', true)->where('is_public', true)->where(fn ($q) => $q->where('stripe_monthly_price_id', $checkout->price_id)->orWhere('stripe_yearly_price_id', $checkout->price_id))->first();
        if (! $plan) {
            return null;
        }
        $interval = $plan->stripe_monthly_price_id === $checkout->price_id ? 'month' : 'year';

        return ['plan_id' => $plan->id, 'plan_name' => $plan->name, 'interval' => $interval, 'amount' => $interval === 'month' ? $plan->monthly_price : $plan->yearly_price, 'currency' => $plan->currency];
    }

    public function portal(Request $request, StripeBillingService $stripe)
    {
        abort_unless($stripe->enabled(), 503, 'Stripe billing is not enabled.');
        abort_unless($request->user()->stripe_customer_id, 422, 'No Stripe billing account exists yet.');
        $parameters = ['customer' => $request->user()->stripe_customer_id, 'return_url' => rtrim(config('shortener.frontend_url'), '/').'/dashboard/billing'];
        if (filled(config('services.stripe.portal_configuration_id'))) {
            $parameters['configuration'] = config('services.stripe.portal_configuration_id');
        }
        $session = $stripe->api('post', 'billing_portal/sessions', $parameters);

        return response()->json(['data' => ['url' => $session['url']]]);
    }

    public function receipt(Request $request, StripeBillingService $stripe)
    {
        $user = $request->user();
        $checkout = DB::table('billing_checkouts')->where('user_id', $user->id)->first();
        if (! $stripe->enabled() || ! $checkout?->session_id || ! $user->stripe_customer_id) {
            return response()->json(['data' => null])->header('Cache-Control', 'private, no-store');
        }
        $session = $stripe->api('get', 'checkout/sessions/'.rawurlencode($checkout->session_id));
        abort_unless(($session['id'] ?? null) === $checkout->session_id && ($session['customer'] ?? null) === $user->stripe_customer_id && (string) ($session['client_reference_id'] ?? '') === (string) $user->id, 403);
        if (($session['mode'] ?? '') !== 'subscription' || ($session['status'] ?? '') !== 'complete' || ($session['payment_status'] ?? '') !== 'paid' || (int) ($session['amount_total'] ?? 0) <= 0 || ! preg_match('/^[a-zA-Z]{3}$/', $session['currency'] ?? '')) {
            return response()->json(['data' => null])->header('Cache-Control', 'private, no-store');
        }

        $plan = Plan::where('stripe_monthly_price_id', $checkout->price_id)->orWhere('stripe_yearly_price_id', $checkout->price_id)->first();
        $interval = $plan ? ($plan->stripe_monthly_price_id === $checkout->price_id ? 'month' : 'year') : null;

        return response()->json(['data' => ['verified' => true, 'event_id' => hash_hmac('sha256', $session['id'], config('app.key')), 'value' => $session['amount_total'] / 100, 'currency' => strtoupper($session['currency']), 'plan_id' => $plan?->id, 'billing_interval' => $interval]])->header('Cache-Control', 'private, no-store');
    }

    public function webhook(Request $request, StripeBillingService $stripe)
    {
        $secret = config('services.stripe.webhook_secret');
        abort_unless(filled($secret), 503, 'Webhook is not configured.');
        $signature = $request->header('Stripe-Signature', '');
        $parts = [];
        foreach (explode(',', $signature) as $part) {
            $pair = explode('=', $part, 2);
            if (count($pair) === 2) {
                $parts[$pair[0]][] = $pair[1];
            }
        }
        $timestamp = $parts['t'][0] ?? '';
        abort_unless(ctype_digit($timestamp) && abs(time() - (int) $timestamp) <= 300, 400, 'Invalid webhook signature.');
        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);
        abort_unless(collect($parts['v1'] ?? [])->contains(fn ($value) => hash_equals($expected, $value)), 400, 'Invalid webhook signature.');
        $event = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        abort_unless(is_string($event['id'] ?? null) && is_string($event['type'] ?? null), 400);
        $lock = Cache::lock('stripe-event:'.$event['id'], 120);
        abort_unless($lock->get(), 409);
        try {
            DB::transaction(function () use ($event, $stripe) {
                if (DB::table('stripe_events')->where('id', $event['id'])->exists()) {
                    return;
                }
                if (in_array($event['type'], ['customer.subscription.created', 'customer.subscription.updated', 'customer.subscription.deleted'])) {
                    $stripe->synchronize($event['data']['object']);
                }
                DB::table('stripe_events')->insert(['id' => $event['id'], 'type' => $event['type'], 'processed_at' => now()]);
            });
        } finally {
            $lock->release();
        }

        return response()->json(['received' => true]);
    }
}

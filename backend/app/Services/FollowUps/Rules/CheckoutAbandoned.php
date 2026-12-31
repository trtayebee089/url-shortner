<?php

namespace App\Services\FollowUps\Rules;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\BillingService;
use App\Services\FollowUps\Due;
use App\Services\FollowUps\FollowUpRule;
use App\Services\FollowUps\Links;
use App\Services\FollowUps\Owners;
use App\Services\FollowUps\Steps;
use App\Services\FollowUps\Timing;
use App\Services\StripeBillingService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Chose a plan, went to Stripe and left without paying. Counted from the moment the checkout page expired.
 * A checkout that produced a subscription, even a failed one, belongs to PaymentIncomplete instead.
 */
class CheckoutAbandoned implements FollowUpRule
{
    public function __construct(private BillingService $billing, private StripeBillingService $stripe) {}

    public function due(CarbonInterface $now): iterable
    {
        if (! $this->stripe->enabled()) {
            return;
        }
        $days = ['checkout_abandoned' => 0] + Timing::days('checkout_abandoned_3');
        $checkouts = DB::table('billing_checkouts')->where('expires_at', '<=', $now)->where('expires_at', '>', $now->copy()->subDays(max($days) + 3))->orderBy('user_id')->get();
        foreach ($checkouts as $checkout) {
            $expired = Carbon::parse($checkout->expires_at);
            $key = Steps::due($expired, $days, $now);
            $user = $key !== null ? User::find($checkout->user_id) : null;
            if (! Owners::includes($user) || $this->billing->current($user) !== null
                || Subscription::where('user_id', $user->id)->where('created_at', '>=', $expired->copy()->subMinutes(31))->exists()) {
                continue;
            }
            $plan = Plan::where('is_active', true)->where('is_public', true)->where(fn ($query) => $query->where('stripe_monthly_price_id', $checkout->price_id)->orWhere('stripe_yearly_price_id', $checkout->price_id))->first();
            if ($plan) {
                // Once per checkout: choosing a plan again later is a new occurrence.
                yield new Due($user, $key, 'checkout:'.$expired->getTimestamp(), ['plan' => $plan->name, 'url' => Links::app('/dashboard/billing')]);
            }
        }
    }
}

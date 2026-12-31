<?php

namespace App\Services\FollowUps\Rules;

use App\Models\Subscription;
use App\Services\BillingService;
use App\Services\FollowUps\Due;
use App\Services\FollowUps\FollowUpRule;
use App\Services\FollowUps\Links;
use App\Services\FollowUps\Owners;
use App\Services\FollowUps\Steps;
use App\Services\FollowUps\Timing;
use Carbon\CarbonInterface;

/**
 * Subscribed through Stripe, but the first payment was never completed (Stripe status "incomplete",
 * then "incomplete_expired"). The first email waits an hour, in case the customer is still confirming with their bank.
 */
class PaymentIncomplete implements FollowUpRule
{
    public const WAIT_HOURS = 1;

    public function __construct(private BillingService $billing) {}

    public function due(CarbonInterface $now): iterable
    {
        $days = ['payment_incomplete' => 0] + Timing::days('payment_incomplete_3');
        $subscriptions = Subscription::query()->where('provider', 'stripe')->whereIn('status', ['incomplete', 'incomplete_expired'])
            ->where('created_at', '>', $now->copy()->subDays(max($days) + 3))->with(['user', 'plan']);
        foreach ($subscriptions->lazyById(200) as $subscription) {
            $key = Steps::due($subscription->created_at->copy()->addHours(self::WAIT_HOURS), $days, $now);
            if ($key === null || ! Owners::includes($subscription->user)
                // They paid after all, or tried again: the newer attempt is the one to follow up.
                || $this->billing->current($subscription->user) !== null
                || Subscription::where('user_id', $subscription->user_id)->where('id', '>', $subscription->id)->exists()) {
                continue;
            }
            yield new Due($subscription->user, $key, 'sub:'.$subscription->id, ['plan' => $subscription->plan->name, 'url' => Links::app('/dashboard/billing')]);
        }
    }
}

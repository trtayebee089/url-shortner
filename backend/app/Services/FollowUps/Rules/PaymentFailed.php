<?php

namespace App\Services\FollowUps\Rules;

use App\Models\Subscription;
use App\Services\BillingService;
use App\Services\FollowUps\Due;
use App\Services\FollowUps\FollowUpRule;
use App\Services\FollowUps\Links;
use App\Services\FollowUps\Owners;
use App\Services\FollowUps\Steps;
use Carbon\CarbonInterface;

/**
 * A Stripe renewal payment failed, so the plan's features are paused. Stripe moves the subscription into
 * its new period when the charge fails, so the period start is the moment it happened.
 */
class PaymentFailed implements FollowUpRule
{
    public function __construct(private BillingService $billing) {}

    public function due(CarbonInterface $now): iterable
    {
        $subscriptions = Subscription::query()->where('provider', 'stripe')->whereIn('status', ['past_due', 'unpaid'])
            ->whereBetween('starts_at', [$now->copy()->subHours(Steps::WINDOW_HOURS), $now])->with(['user', 'plan']);
        foreach ($subscriptions->lazyById(200) as $subscription) {
            if (! Owners::includes($subscription->user) || $this->billing->current($subscription->user) !== null || ! Steps::within($subscription->starts_at, $now)) {
                continue;
            }
            // Once per billing period.
            yield new Due($subscription->user, 'payment_failed', 'sub:'.$subscription->id.':'.$subscription->starts_at->getTimestamp(), ['plan' => $subscription->plan->name, 'url' => Links::app('/dashboard/billing')]);
        }
    }
}

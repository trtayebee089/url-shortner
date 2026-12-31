<?php

namespace App\Services\FollowUps\Rules;

use App\Models\Plan;
use App\Models\Subscription;
use App\Services\BillingService;
use App\Services\FollowUps\Due;
use App\Services\FollowUps\FollowUpRule;
use App\Services\FollowUps\Links;
use App\Services\FollowUps\Owners;
use App\Services\FollowUps\Steps;
use Carbon\CarbonInterface;

/**
 * A paid period ran out and nothing replaced it. The renewal reminders cover the days before; this is the one
 * email after. A subscription that was cut short on purpose (cancelled at once) is not followed up.
 */
class PlanEnded implements FollowUpRule
{
    public function __construct(private BillingService $billing) {}

    public function due(CarbonInterface $now): iterable
    {
        $subscriptions = Subscription::query()->where('amount', '>', 0)
            ->where(fn ($query) => $query->whereIn('status', ['active', 'trialing'])->orWhere(fn ($query) => $query->where('status', 'cancelled')->where('cancel_at_period_end', true)))
            ->whereBetween('ends_at', [$now->copy()->subHours(Steps::WINDOW_HOURS), $now])->with(['user', 'plan']);
        $free = null;
        foreach ($subscriptions->lazyById(200) as $subscription) {
            if (! Owners::includes($subscription->user) || $this->billing->current($subscription->user) !== null || ! Steps::within($subscription->ends_at, $now)
                // A newer subscription that is being paid for or chased has its own messages.
                || Subscription::where('user_id', $subscription->user_id)->where('id', '>', $subscription->id)->exists()) {
                continue;
            }
            $free ??= Plan::where('is_default', true)->value('name') ?? 'free';
            yield new Due($subscription->user, 'plan_ended', 'sub:'.$subscription->id, ['plan' => $subscription->plan->name, 'free_plan' => $free, 'url' => Links::app('/dashboard/billing')]);
        }
    }
}

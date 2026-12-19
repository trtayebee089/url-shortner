<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;

class BillingService
{
    public function current(User $user): ?Subscription
    {
        return Subscription::where('user_id', $user->id)->whereIn('status', ['active', 'trialing'])
            ->where('starts_at', '<=', now())->where('ends_at', '>', now())->latest('id')->with('plan')->first();
    }

    /** A manually arranged subscription close enough to its end that the customer may pay online for the next period. */
    public function renewable(User $user): ?Subscription
    {
        $current = $this->current($user);

        return $current && $current->provider !== 'stripe' && $current->ends_at->lte(now()->addDays(30)) ? $current : null;
    }

    public function plan(User $user): ?Plan
    {
        return $this->current($user)?->plan ?? Plan::where('is_default', true)->first();
    }

    /** Whether the account's plan includes a feature from the pricing catalog. Staff accounts are not limited by plans. */
    public function allows(User $user, string $feature): bool
    {
        if ($user->role !== 'user') {
            return true;
        }
        $plan = $this->plan($user);
        // A plan saved before feature lists existed follows the catalog defaults for its tier.
        $rows = $plan?->comparison_features ?? PricingCatalog::defaults(! $plan || $plan->is_default ? 'starter' : strtolower($plan->slug));
        foreach ($rows as $row) {
            if (($row['key'] ?? null) === $feature) {
                return (bool) ($row['included'] ?? false) && (PricingCatalog::FEATURES[$feature]['implemented'] ?? false);
            }
        }

        return false;
    }

    public function audit(?User $actor, string $action, string $type, int $id, array $changes): void
    {
        AdminAuditLog::create(['actor_id' => $actor?->id, 'action' => $action, 'subject_type' => $type, 'subject_id' => $id, 'changes' => $changes]);
    }
}

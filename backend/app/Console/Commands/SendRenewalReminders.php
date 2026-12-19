<?php

namespace App\Console\Commands;

use App\Mail\RenewalReminderMail;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\BillingService;
use App\Services\PlatformSettings;
use App\Services\StripeBillingService;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendRenewalReminders extends Command
{
    /** Days before the end of a paid period on which a customer is reminded. */
    public const DAYS = [30, 14, 7, 3, 1];

    protected $signature = 'billing:send-renewal-reminders {--dry-run : List who would be emailed without sending}';

    protected $description = 'Email customers whose paid subscription is about to expire';

    public function handle(PlatformSettings $settings, StripeBillingService $stripe, BillingService $billing): int
    {
        // Console runs skip the API middleware that loads the saved SMTP and Stripe settings.
        $settings->applyRuntime();
        $site = $settings->values('site');
        $timezone = config('shortener.reminder_timezone', 'Asia/Dhaka');
        $today = now($timezone)->startOfDay();
        $context = [
            'site' => $site['name'], 'support_email' => $site['support_email'],
            'billing_url' => rtrim(config('shortener.frontend_url'), '/').'/dashboard/billing?renew=1',
            'free_plan' => Plan::where('is_default', true)->value('name') ?? 'free',
        ];
        $sent = $failed = 0;

        $expiring = Subscription::whereIn('status', ['active', 'trialing'])->where('starts_at', '<=', now())
            ->whereBetween('ends_at', [now(), now()->addDays(max(self::DAYS) + 2)])->with(['user', 'plan'])->orderBy('id');
        foreach ($expiring->lazyById(200) as $subscription) {
            $stripeManaged = $subscription->provider === 'stripe';
            $days = (int) $today->diffInDays($subscription->ends_at->copy()->timezone($timezone)->startOfDay());
            $term = $subscription->starts_at->diffInDays($subscription->ends_at);
            if (! in_array($days, self::DAYS, true)
                // A 30-day notice on a one-month plan would arrive the day it was bought.
                || $days * 2 > $term
                || $subscription->amount <= 0
                || $subscription->user->status !== 'active'
                // Stripe charges these automatically; nothing is expiring.
                || ($stripeManaged && ! $subscription->cancel_at_period_end)
                || $this->alreadyRenewed($subscription)) {
                continue;
            }
            $key = ['subscription_id' => $subscription->id, 'days_before' => $days, 'period_ends_on' => $subscription->ends_at->toDateString()];
            if (DB::table('subscription_reminders')->where($key)->exists()) {
                continue;
            }
            if ($this->option('dry-run')) {
                $this->line("Would remind subscription {$subscription->id} ({$days} days left)");

                continue;
            }
            try {
                // Claim the reminder first so two overlapping runs cannot both send it.
                DB::table('subscription_reminders')->insert($key + ['sent_at' => now()]);
            } catch (UniqueConstraintViolationException) {
                continue;
            }
            try {
                $delivered = Mail::to($subscription->user->email)->send(new RenewalReminderMail($subscription, $days, $context + [
                    'online' => $stripe->enabled() && ($stripeManaged || filled($subscription->interval === 'year' ? $subscription->plan->stripe_yearly_price_id : $subscription->plan->stripe_monthly_price_id)),
                    'resume' => $stripeManaged,
                ]));
                if ($delivered === null) {
                    throw new \RuntimeException('Email sending was cancelled.');
                }
                $billing->audit(null, 'subscription.reminder_sent', 'subscription', $subscription->id, ['days_before' => $days]);
                $sent++;
            } catch (Throwable $exception) {
                // Release the claim so the later run today retries. Transport errors can hold SMTP credentials; keep only the class.
                DB::table('subscription_reminders')->where($key)->delete();
                $billing->audit(null, 'subscription.reminder_failed', 'subscription', $subscription->id, ['days_before' => $days, 'error_type' => $exception::class]);
                $failed++;
            }
        }
        $this->info("Renewal reminders sent: {$sent}; failed: {$failed}.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** True when the customer already has cover beyond this period. */
    private function alreadyRenewed(Subscription $subscription): bool
    {
        return Subscription::where('user_id', $subscription->user_id)->where('id', '!=', $subscription->id)->whereIn('status', ['active', 'trialing'])
            ->where(fn ($q) => $q->where('ends_at', '>', $subscription->ends_at)
                ->orWhere(fn ($q) => $q->where('provider', 'stripe')->where('cancel_at_period_end', false)->where('ends_at', '>=', $subscription->ends_at)))
            ->exists();
    }
}

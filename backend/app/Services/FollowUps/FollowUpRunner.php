<?php

namespace App\Services\FollowUps;

use App\Mail\FollowUpMail;
use App\Services\PlatformSettings;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class FollowUpRunner
{
    /** @var list<class-string<FollowUpRule>> */
    public const RULES = [
        Rules\EmailUnverified::class,
        Rules\NothingCreated::class,
        Rules\PageUnpublished::class,
        Rules\PageQuiet::class,
        Rules\CheckoutAbandoned::class,
        Rules\PaymentIncomplete::class,
        Rules\PaymentFailed::class,
        Rules\PlanEnded::class,
    ];

    /** @param  list<class-string<FollowUpRule>>|null  $rules */
    public function __construct(private PlatformSettings $settings, private ?array $rules = null) {}

    /**
     * @return list<array{email:string,key:string,scope:string,outcome:string}> One row per decision.
     */
    public function run(?CarbonInterface $now = null, bool $dryRun = false): array
    {
        $now ??= now();
        $settings = $this->settings->values('followups');
        // A dry run works while switched off: it is how to see who would be written to before anything can go out.
        if (! $settings['enabled'] && ! $dryRun) {
            return [];
        }
        $test = (bool) $settings['test_mode'];
        $report = [];
        foreach ($this->rules ?? self::RULES as $rule) {
            try {
                foreach (app($rule)->due($now) as $due) {
                    $report[] = ['email' => $due->user->email, 'key' => $due->key, 'scope' => $due->scope, 'outcome' => $this->deliver($due, $test, (string) $settings['test_email'], $dryRun, $now)];
                }
            } catch (Throwable $e) {
                // One broken rule never stops the rest of the run.
                Log::error('Follow-up rule failed', ['rule' => $rule, 'error' => $e->getMessage()]);
            }
        }

        return $report;
    }

    private function deliver(Due $due, bool $test, string $testEmail, bool $dryRun, CarbonInterface $now): string
    {
        // Consent is checked here and nowhere else, and before the claim: a row claimed for someone
        // who could not receive the message would block it for good.
        if (! Owners::includes($due->user) || $due->user->unsubscribed_at !== null) {
            return 'no consent';
        }
        $log = ['user_id' => $due->user->id, 'key' => $due->key, 'scope' => $due->scope, 'channel' => 'email', 'test' => $test];
        if ($dryRun) {
            return DB::table('followup_sends')->where($log)->exists() ? 'already sent' : 'would send';
        }
        $target = $test ? $testEmail : $due->user->email;
        if ($target === '') {
            return 'no test target';
        }
        try {
            // The unique index is the guarantee, not a "was it sent?" query before it.
            $id = DB::table('followup_sends')->insertGetId($log + ['sent_at' => $now]);
        } catch (UniqueConstraintViolationException) {
            return 'already sent';
        }
        try {
            Mail::to($target)->queue(new FollowUpMail($due->user, $due->key, $due->params, $test, $id));
        } catch (Throwable $e) {
            // Give the claim back so the next run tries again. Transport errors can hold credentials; keep only the class.
            DB::table('followup_sends')->where('id', $id)->delete();
            Log::warning('Follow-up not sent', ['key' => $due->key, 'user_id' => $due->user->id, 'error_type' => $e::class]);

            return 'failed';
        }

        return 'sent';
    }
}

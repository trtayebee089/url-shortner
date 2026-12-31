<?php

namespace Tests\Feature\FollowUps;

use App\Models\BioPage;
use App\Models\Link;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\User;
use App\Services\FollowUps\FollowUpRule;
use App\Services\FollowUps\Rules\CheckoutAbandoned;
use App\Services\FollowUps\Rules\EmailUnverified;
use App\Services\FollowUps\Rules\NothingCreated;
use App\Services\FollowUps\Rules\PageQuiet;
use App\Services\FollowUps\Rules\PageUnpublished;
use App\Services\FollowUps\Rules\PaymentFailed;
use App\Services\FollowUps\Rules\PaymentIncomplete;
use App\Services\FollowUps\Rules\PlanEnded;
use App\Services\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FollowUpRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-01-10 12:00:00');
        config(['bio.enabled' => true, 'shortener.frontend_url' => 'https://247.bd', 'services.stripe.enabled' => true, 'services.stripe.secret' => 'sk_test_x', 'services.stripe.webhook_secret' => 'whsec_x']);
    }

    /** @return list<string> "key|scope" of everything the rule reports at this moment. */
    private function due(string $rule, ?string $at = null): array
    {
        /** @var FollowUpRule $instance */
        $instance = app($rule);

        return collect($instance->due($at ? Carbon::parse($at) : now()))->map(fn ($due) => $due->key.'|'.$due->scope)->all();
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['created_at' => now()]);
    }

    private function plan(): Plan
    {
        $plan = Plan::where('is_default', false)->orderBy('id')->first();
        $plan->forceFill(['monthly_price' => 900, 'stripe_monthly_price_id' => 'price_pro', 'is_active' => true, 'is_public' => true])->save();

        return $plan;
    }

    private function subscription(User $user, array $attributes = []): Subscription
    {
        $subscription = new Subscription;
        $subscription->forceFill($attributes + ['user_id' => $user->id, 'plan_id' => $this->plan()->id, 'provider' => 'stripe', 'status' => 'active', 'interval' => 'month', 'amount' => 900, 'currency' => 'USD', 'starts_at' => now(), 'ends_at' => now()->addMonth(), 'created_at' => now(), 'updated_at' => now()])->save();

        return $subscription;
    }

    private function page(User $user, array $attributes = []): BioPage
    {
        $page = new BioPage;
        $page->forceFill($attributes + ['user_id' => $user->id, 'username' => 'maya'.$user->id, 'draft_document' => [], 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()])->save();

        return $page;
    }

    private function publish(BioPage $page, string $at): void
    {
        $id = DB::table('bio_page_revisions')->insertGetId(['bio_page_id' => $page->id, 'revision_number' => 1, 'draft_version' => 1, 'document' => '{}', 'published_at' => $at, 'created_at' => $at]);
        $page->forceFill(['status' => 'published', 'published_revision_id' => $id])->save();
    }

    public function test_an_unconfirmed_email_is_reminded_on_days_one_three_and_seven_and_never_late(): void
    {
        User::factory()->unverified()->create(['created_at' => '2027-01-10 12:00:00']);

        $this->assertSame([], $this->due(EmailUnverified::class, '2027-01-11 11:00:00'));
        $this->assertSame(['unverified_1|'], $this->due(EmailUnverified::class, '2027-01-11 12:00:00'));
        // The first reminder's window still overlaps: only the latest one is due.
        $this->assertSame(['unverified_3|'], $this->due(EmailUnverified::class, '2027-01-13 12:30:00'));
        $this->assertSame([], $this->due(EmailUnverified::class, '2027-01-15 13:00:00'));
        $this->assertSame(['unverified_7|'], $this->due(EmailUnverified::class, '2027-01-17 12:00:00'));
        // Switching on weeks later mails no backlog.
        $this->assertSame([], $this->due(EmailUnverified::class, '2027-01-19 12:00:00'));
    }

    public function test_the_unconfirmed_reminder_leaves_out_confirmed_disabled_and_staff_accounts_and_follows_the_saved_days(): void
    {
        User::factory()->create(['created_at' => now()]);
        User::factory()->unverified()->create(['created_at' => now(), 'status' => 'disabled']);
        User::factory()->unverified()->create(['created_at' => now(), 'role' => 'admin']);
        $this->assertSame([], $this->due(EmailUnverified::class, '2027-01-11 12:00:00'));

        User::factory()->unverified()->create(['created_at' => now()]);
        PlatformSetting::create(['section' => 'followups', 'payload' => ['day_unverified_1' => 2], 'version' => 1]);
        $this->assertSame([], $this->due(EmailUnverified::class, '2027-01-11 12:00:00'));
        $this->assertSame(['unverified_1|'], $this->due(EmailUnverified::class, '2027-01-12 12:00:00'));
    }

    public function test_the_unconfirmed_reminder_button_confirms_the_address(): void
    {
        $user = User::factory()->unverified()->create(['created_at' => now()]);
        $due = collect(app(EmailUnverified::class)->due(now()->addDay()))->first();

        Carbon::setTestNow(now()->addDays(3));
        $this->get($due->params['url'])->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_nothing_created_is_counted_from_the_day_the_email_was_confirmed(): void
    {
        $this->user(['created_at' => '2027-01-01 12:00:00', 'email_verified_at' => '2027-01-10 12:00:00']);

        $this->assertSame([], $this->due(NothingCreated::class, '2027-01-10 13:00:00'));
        $this->assertSame(['no_page_1|'], $this->due(NothingCreated::class, '2027-01-11 13:00:00'));
        $this->assertSame(['no_page_4|'], $this->due(NothingCreated::class, '2027-01-14 13:00:00'));
        $this->assertSame([], $this->due(NothingCreated::class, '2027-01-16 13:00:00'));
    }

    public function test_nothing_created_leaves_out_people_who_made_a_page_or_a_link_or_have_not_confirmed(): void
    {
        $this->page($this->user());
        Link::factory()->create(['user_id' => $this->user()->id]);
        User::factory()->unverified()->create(['created_at' => now()]);

        $this->assertSame([], $this->due(NothingCreated::class, '2027-01-11 13:00:00'));
    }

    public function test_a_draft_page_is_reminded_until_it_is_published(): void
    {
        $page = $this->page($this->user());

        $this->assertSame([], $this->due(PageUnpublished::class, '2027-01-11 11:00:00'));
        $this->assertSame(['unpublished_1|'], $this->due(PageUnpublished::class, '2027-01-11 12:00:00'));
        $this->assertSame(['unpublished_3|'], $this->due(PageUnpublished::class, '2027-01-13 12:00:00'));
        $this->publish($page, '2027-01-13 12:00:00');
        $this->assertSame([], $this->due(PageUnpublished::class, '2027-01-13 13:00:00'));
    }

    public function test_a_published_page_nobody_opened_gets_one_nudge_a_week_later(): void
    {
        $quiet = $this->page($this->user());
        $this->publish($quiet, '2027-01-10 12:00:00');
        $visited = $this->page($this->user());
        $this->publish($visited, '2027-01-10 12:00:00');
        DB::table('bio_page_daily_stats')->insert(['bio_page_id' => $visited->id, 'stat_date' => '2027-01-16', 'views' => 3, 'clicks' => 0, 'updated_at' => now()]);

        $this->assertSame([], $this->due(PageQuiet::class, '2027-01-17 11:00:00'));
        $due = collect(app(PageQuiet::class)->due(Carbon::parse('2027-01-17 12:00:00')));
        $this->assertSame([$quiet->user_id], $due->map(fn ($due) => $due->user->id)->all());
        $this->assertSame('247.bd/@'.$quiet->username, $due[0]->params['page_url']);
        $this->assertSame([], $this->due(PageQuiet::class, '2027-01-19 12:00:00'));
    }

    public function test_the_quiet_page_nudge_is_held_back_when_no_page_at_all_was_counted(): void
    {
        $this->publish($this->page($this->user()), '2027-01-10 12:00:00');

        // No views anywhere may mean our own counting is down, not that the page is unshared.
        $this->assertSame([], $this->due(PageQuiet::class, '2027-01-17 12:00:00'));
    }

    public function test_an_unfinished_checkout_is_followed_up_twice_per_checkout(): void
    {
        $this->plan();
        $user = $this->user();
        DB::table('billing_checkouts')->insert(['user_id' => $user->id, 'price_id' => 'price_pro', 'request_key' => (string) Str::uuid(), 'expires_at' => '2027-01-10 12:31:00']);
        $scope = 'checkout:'.Carbon::parse('2027-01-10 12:31:00')->getTimestamp();

        $this->assertSame([], $this->due(CheckoutAbandoned::class, '2027-01-10 12:20:00'));
        $this->assertSame(['checkout_abandoned|'.$scope], $this->due(CheckoutAbandoned::class, '2027-01-10 13:00:00'));
        $this->assertSame(['checkout_abandoned_3|'.$scope], $this->due(CheckoutAbandoned::class, '2027-01-13 13:00:00'));
        $this->assertSame([], $this->due(CheckoutAbandoned::class, '2027-01-15 13:00:00'));
    }

    public function test_a_checkout_that_led_to_a_subscription_or_was_dismissed_is_not_called_unfinished(): void
    {
        $this->plan();
        $paid = $this->user();
        $failed = $this->user();
        foreach ([$paid, $failed] as $user) {
            DB::table('billing_checkouts')->insert(['user_id' => $user->id, 'price_id' => 'price_pro', 'request_key' => (string) Str::uuid(), 'expires_at' => '2027-01-10 12:31:00']);
        }
        $this->subscription($paid);
        $this->subscription($failed, ['status' => 'incomplete']);

        $this->assertSame([], $this->due(CheckoutAbandoned::class, '2027-01-10 13:00:00'));

        config(['services.stripe.enabled' => false]);
        DB::table('subscriptions')->delete();
        $this->assertSame([], $this->due(CheckoutAbandoned::class, '2027-01-10 13:00:00'));
    }

    public function test_an_incomplete_first_payment_is_followed_up_after_an_hour_and_on_day_three(): void
    {
        $subscription = $this->subscription($this->user(), ['status' => 'incomplete_expired']);
        $scope = 'sub:'.$subscription->id;

        $this->assertSame([], $this->due(PaymentIncomplete::class, '2027-01-10 12:30:00'));
        $this->assertSame(['payment_incomplete|'.$scope], $this->due(PaymentIncomplete::class, '2027-01-10 13:00:00'));
        $this->assertSame(['payment_incomplete_3|'.$scope], $this->due(PaymentIncomplete::class, '2027-01-13 13:00:00'));
        $this->assertSame([], $this->due(PaymentIncomplete::class, '2027-01-15 13:00:00'));
    }

    public function test_an_incomplete_payment_is_dropped_once_the_customer_pays_or_tries_again(): void
    {
        $retried = $this->user();
        $this->subscription($retried, ['status' => 'incomplete_expired']);
        $second = $this->subscription($retried, ['status' => 'incomplete']);
        $paid = $this->user();
        $this->subscription($paid, ['status' => 'incomplete_expired']);
        $this->subscription($paid, ['provider' => 'manual']);

        $this->assertSame(['payment_incomplete|sub:'.$second->id], $this->due(PaymentIncomplete::class, '2027-01-10 13:00:00'));
    }

    public function test_a_failed_renewal_is_reported_once_per_billing_period(): void
    {
        $subscription = $this->subscription($this->user(), ['status' => 'past_due', 'starts_at' => '2027-01-10 12:00:00']);
        $this->subscription($this->user(), ['status' => 'active', 'starts_at' => '2027-01-10 12:00:00']);
        $scope = 'sub:'.$subscription->id.':'.Carbon::parse('2027-01-10 12:00:00')->getTimestamp();

        $this->assertSame(['payment_failed|'.$scope], $this->due(PaymentFailed::class, '2027-01-10 14:00:00'));
        $this->assertSame([], $this->due(PaymentFailed::class, '2027-01-12 14:00:00'));
    }

    public function test_a_plan_that_ran_out_is_followed_up_once_unless_it_was_replaced_or_cut_short(): void
    {
        $ended = $this->subscription($this->user(), ['provider' => 'manual', 'starts_at' => '2026-12-10 12:00:00', 'ends_at' => '2027-01-10 12:00:00']);
        $lapsed = $this->subscription($this->user(), ['status' => 'cancelled', 'cancel_at_period_end' => true, 'starts_at' => '2026-12-10 12:00:00', 'ends_at' => '2027-01-10 12:00:00']);
        // Cancelled at once, renewed, and free subscriptions are left alone.
        $this->subscription($this->user(), ['status' => 'cancelled', 'starts_at' => '2026-12-10 12:00:00', 'ends_at' => '2027-01-10 12:00:00']);
        $renewed = $this->user();
        $this->subscription($renewed, ['provider' => 'manual', 'starts_at' => '2026-12-10 12:00:00', 'ends_at' => '2027-01-10 12:00:00']);
        $this->subscription($renewed, ['starts_at' => '2027-01-10 12:00:00', 'ends_at' => '2027-02-10 12:00:00']);
        $this->subscription($this->user(), ['amount' => 0, 'starts_at' => '2026-12-10 12:00:00', 'ends_at' => '2027-01-10 12:00:00']);

        $this->assertSame([], $this->due(PlanEnded::class, '2027-01-10 11:00:00'));
        $this->assertSame(['plan_ended|sub:'.$ended->id, 'plan_ended|sub:'.$lapsed->id], $this->due(PlanEnded::class, '2027-01-10 13:00:00'));
        $this->assertSame([], $this->due(PlanEnded::class, '2027-01-12 13:00:00'));
    }

    public function test_the_admin_can_save_the_switches_and_days_but_not_out_of_order(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'superadmin']), ['*']);

        $this->getJson('/api/v1/management/settings')->assertOk()
            ->assertJsonPath('data.followups.values.enabled', false)->assertJsonPath('data.followups.values.test_mode', true)
            ->assertJsonPath('data.followups.values.day_unverified_3', 3)->assertJsonPath('data.followup_messages.0.key', 'unverified_1');
        $this->putJson('/api/v1/management/settings/followups', ['version' => 0, 'enabled' => true, 'test_mode' => true, 'test_email' => 'owner@example.test', 'day_unverified_3' => 5])->assertOk()
            ->assertJsonPath('data.followups.values.test_email', 'owner@example.test')->assertJsonPath('data.followups.values.day_unverified_3', 5);
        // The second reminder is on day 5 now, so the last one cannot move to day 4, and nothing is saved.
        $this->putJson('/api/v1/management/settings/followups', ['version' => 1, 'enabled' => true, 'test_mode' => false, 'test_email' => null, 'day_unverified_7' => 4])->assertStatus(422)->assertJsonValidationErrors('day_unverified_7');
        $this->putJson('/api/v1/management/settings/followups', ['version' => 1, 'enabled' => true, 'test_mode' => true, 'day_no_page_1' => 0])->assertStatus(422);
        $this->assertTrue(app(PlatformSettings::class)->values('followups')['test_mode']);
    }
}

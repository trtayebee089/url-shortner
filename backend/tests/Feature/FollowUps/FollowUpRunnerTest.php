<?php

namespace Tests\Feature\FollowUps;

use App\Mail\FollowUpMail;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\FollowUps\Due;
use App\Services\FollowUps\FollowUpRule;
use App\Services\FollowUps\FollowUpRunner;
use App\Services\PlatformSettings;
use App\Support\UnsubscribeToken;
use Carbon\CarbonInterface;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class FakeRule implements FollowUpRule
{
    /** @var list<Due> */
    public static array $dues = [];

    public function due(CarbonInterface $now): iterable
    {
        return self::$dues;
    }
}

class BrokenRule implements FollowUpRule
{
    public function due(CarbonInterface $now): iterable
    {
        throw new RuntimeException('broken');
    }
}

class FollowUpRunnerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->user = User::factory()->create(['email' => 'maya@example.test']);
        FakeRule::$dues = [new Due($this->user, 'no_page_1')];
    }

    private function settings(array $values = []): void
    {
        PlatformSetting::updateOrCreate(['section' => 'followups'], ['payload' => $values + ['enabled' => true, 'test_mode' => false, 'test_email' => ''], 'version' => 1]);
    }

    private function runner(array $rules = [FakeRule::class], bool $dryRun = false): array
    {
        return (new FollowUpRunner(app(PlatformSettings::class), $rules))->run(dryRun: $dryRun);
    }

    public function test_nothing_is_sent_while_switched_off_which_is_the_default(): void
    {
        $this->assertSame([], $this->runner());
        Mail::assertNothingQueued();
    }

    public function test_a_due_message_is_sent_once_however_often_the_run_repeats(): void
    {
        $this->settings();
        $this->assertSame('sent', $this->runner()[0]['outcome']);
        $this->assertSame('already sent', $this->runner()[0]['outcome']);
        Mail::assertQueued(FollowUpMail::class, 1);
        Mail::assertQueued(FollowUpMail::class, fn (FollowUpMail $mail) => $mail->hasTo('maya@example.test') && $mail->key === 'no_page_1' && ! $mail->test);
    }

    public function test_scope_makes_once_mean_once_per_thing(): void
    {
        $this->settings();
        FakeRule::$dues = [new Due($this->user, 'payment_incomplete', 'sub:1'), new Due($this->user, 'payment_incomplete', 'sub:2'), new Due($this->user, 'payment_incomplete', 'sub:1')];
        $this->assertSame(['sent', 'sent', 'already sent'], array_column($this->runner(), 'outcome'));
    }

    public function test_test_mode_reaches_only_the_test_address_and_does_not_use_up_the_real_message(): void
    {
        $this->settings(['test_mode' => true, 'test_email' => 'owner@example.test']);
        $this->assertSame('sent', $this->runner()[0]['outcome']);
        Mail::assertQueued(FollowUpMail::class, fn (FollowUpMail $mail) => $mail->hasTo('owner@example.test') && ! $mail->hasTo('maya@example.test') && $mail->test);

        $this->settings(['test_mode' => false]);
        $this->assertSame('sent', $this->runner()[0]['outcome']);
        Mail::assertQueued(FollowUpMail::class, fn (FollowUpMail $mail) => $mail->hasTo('maya@example.test'));
    }

    public function test_test_mode_without_a_test_address_sends_and_logs_nothing(): void
    {
        $this->settings(['test_mode' => true]);
        $this->assertSame('no test target', $this->runner()[0]['outcome']);
        Mail::assertNothingQueued();
        $this->assertSame(0, DB::table('followup_sends')->count());
    }

    public function test_unsubscribed_disabled_and_staff_accounts_are_not_written_to(): void
    {
        $this->settings();
        FakeRule::$dues = [
            new Due(User::factory()->create(['unsubscribed_at' => now()]), 'no_page_1'),
            new Due(User::factory()->create(['status' => 'disabled']), 'no_page_1'),
            new Due(User::factory()->create(['role' => 'superadmin']), 'no_page_1'),
        ];
        $this->assertSame(['no consent', 'no consent', 'no consent'], array_column($this->runner(), 'outcome'));
        Mail::assertNothingQueued();
        $this->assertSame(0, DB::table('followup_sends')->count());
    }

    public function test_a_dry_run_reports_without_sending_or_logging_even_when_switched_off(): void
    {
        $this->assertSame('would send', $this->runner(dryRun: true)[0]['outcome']);
        Mail::assertNothingQueued();
        $this->assertSame(0, DB::table('followup_sends')->count());
    }

    public function test_a_failed_send_gives_its_claim_back_so_the_next_run_retries(): void
    {
        $this->settings();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('smtp down'));
        $this->assertSame('failed', $this->runner()[0]['outcome']);
        $this->assertSame(0, DB::table('followup_sends')->count());
    }

    public function test_an_email_that_fails_every_retry_gives_its_claim_back(): void
    {
        $this->settings();
        $this->runner();
        $id = DB::table('followup_sends')->value('id');
        (new FollowUpMail($this->user, 'no_page_1', [], false, $id))->failed(new RuntimeException('gone'));
        $this->assertSame(0, DB::table('followup_sends')->count());
    }

    public function test_one_broken_rule_does_not_stop_the_others(): void
    {
        $this->settings();
        $this->assertSame(['sent'], array_column($this->runner([BrokenRule::class, FakeRule::class]), 'outcome'));
    }

    public function test_the_email_is_branded_names_the_customer_and_can_be_unsubscribed_from(): void
    {
        config(['shortener.frontend_url' => 'https://247.bd']);
        $mail = new FollowUpMail($this->user->forceFill(['name' => 'Maya']), 'checkout_abandoned', ['plan' => 'Pro <b>', 'url' => 'https://247.bd/dashboard/billing']);
        $token = UnsubscribeToken::for($this->user);

        $mail->assertHasSubject('Your Pro <b> plan is not active yet');
        $mail->assertSeeInHtml('Hello Maya,');
        $mail->assertSeeInHtml('You chose the Pro <b> plan on 247.bd');
        $mail->assertSeeInHtml('https://247.bd/unsubscribe?t='.$token, false);
        $mail->assertSeeInText('Finish checkout');
        $this->assertStringContainsString('background:#244f3a', $mail->render());
        $headers = $mail->headers()->text;
        $this->assertStringContainsString('/api/v1/unsubscribe?t='.$token, $headers['List-Unsubscribe']);
        $this->assertSame('List-Unsubscribe=One-Click', $headers['List-Unsubscribe-Post']);
    }

    public function test_a_test_copy_is_marked_and_cannot_unsubscribe_the_customer(): void
    {
        $mail = new FollowUpMail($this->user, 'no_page_1', [], true);

        $mail->assertHasSubject('[Test for maya@example.test] Your 247.bd page is one step away');
        $this->assertStringNotContainsString('unsubscribe?t=', $mail->render());
        $this->assertSame([], $mail->headers()->text);
    }

    public function test_the_unsubscribe_link_changes_nothing_until_the_button_is_pressed(): void
    {
        $url = '/api/v1/unsubscribe?t='.UnsubscribeToken::for($this->user);

        $this->getJson($url)->assertOk()->assertJsonPath('data.email', 'm***@example.test')->assertJsonPath('data.unsubscribed', false);
        $this->assertNull($this->user->fresh()->unsubscribed_at);
        // A mail client's one-click button posts with no fields.
        $this->post($url)->assertOk()->assertJsonPath('data.unsubscribed', true);
        $this->assertNotNull($this->user->fresh()->unsubscribed_at);
        $this->postJson($url, ['subscribed' => true])->assertOk()->assertJsonPath('data.unsubscribed', false);
        $this->assertNull($this->user->fresh()->unsubscribed_at);
    }

    public function test_a_tampered_unsubscribe_token_is_refused(): void
    {
        $other = User::factory()->create();
        [$id] = explode('.', UnsubscribeToken::for($other));
        [, $signature] = explode('.', UnsubscribeToken::for($this->user));

        $this->postJson('/api/v1/unsubscribe?t='.$id.'.'.$signature)->assertNotFound();
        $this->getJson('/api/v1/unsubscribe?t=nonsense')->assertNotFound();
        $this->getJson('/api/v1/unsubscribe')->assertNotFound();
        $this->assertNull($other->fresh()->unsubscribed_at);
    }

    public function test_the_command_reports_and_is_scheduled_hourly(): void
    {
        $this->artisan('followups:run')->expectsOutputToContain('switched off')->assertSuccessful();
        $this->artisan('followups:run --dry-run')->expectsOutputToContain('0 decision(s).')->assertSuccessful();
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command, 'followups:run'));
        $this->assertSame('0 * * * *', $event->expression);
    }
}

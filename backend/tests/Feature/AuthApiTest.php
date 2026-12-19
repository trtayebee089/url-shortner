<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receives_token(): void
    {
        Notification::fake();
        $response = $this->postJson('/api/v1/auth/register', ['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'SecurePass!123', 'password_confirmation' => 'SecurePass!123']);
        $response->assertCreated()->assertJsonPath('data.user.email', 'ada@example.com')->assertJsonStructure(['data' => ['token']]);
        $user = User::where('email', 'ada@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->withToken($response->json('data.token'))->getJson('/api/v1/links')->assertForbidden();
        $this->assertNotNull($user->tokens()->first()->expires_at);
    }

    public function test_user_can_login_and_invalid_credentials_are_rejected(): void
    {
        User::factory()->create(['email' => 'user@example.com', 'password' => Hash::make('SecurePass!123')]);
        $this->postJson('/api/v1/auth/login', ['email' => 'user@example.com', 'password' => 'SecurePass!123'])->assertOk()->assertJsonStructure(['data' => ['token']]);
        $this->postJson('/api/v1/auth/login', ['email' => 'user@example.com', 'password' => 'wrong'])->assertUnprocessable();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create(['email' => 'blocked@example.com', 'password' => Hash::make('SecurePass!123'), 'status' => 'disabled']);
        $this->postJson('/api/v1/auth/login', ['email' => 'blocked@example.com', 'password' => 'SecurePass!123'])->assertUnprocessable();
    }

    public function test_existing_token_cannot_bypass_disabled_account(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'status' => 'disabled']);
        Sanctum::actingAs($user, ['*']);
        $this->getJson('/api/v1/links')->assertForbidden();
        $this->getJson('/api/v1/auth/me')->assertOk();
        $this->postJson('/api/v1/auth/logout')->assertOk();
    }

    public function test_signed_email_verification_link_marks_account_verified(): void
    {
        config(['shortener.frontend_url' => 'https://247.example.test']);
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $response = $this->get($url)->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://247.example.test/login?verified=1&proof=', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->postJson('/api/v1/auth/email/verification-proof', ['proof' => $query['proof']])->assertOk()->assertJsonPath('verified', true);
        $this->postJson('/api/v1/auth/email/verification-proof', ['proof' => $query['proof']])->assertOk()->assertJsonPath('verified', false);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_invalid_and_expired_email_verification_links_are_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $wrongHashUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), ['id' => $user->id, 'hash' => sha1('wrong@example.com')]);
        $expiredUrl = URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->get($wrongHashUrl)->assertForbidden();
        $this->get($expiredUrl)->assertForbidden();
        $this->postJson('/api/v1/auth/email/verification-proof', ['proof' => str_repeat('x', 64)])->assertOk()->assertJsonPath('verified', false);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_password_reset_request_is_neutral_for_unknown_accounts(): void
    {
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'missing@example.com'])
            ->assertOk()
            ->assertJsonPath('message', 'If that email exists, a reset link has been sent.');
    }

    public function test_password_reset_changes_password_and_revokes_existing_tokens(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.com']);
        $user->createToken('existing-session', ['*']);
        $token = Password::createToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'NewSecurePass!123',
            'password_confirmation' => 'NewSecurePass!123',
        ])->assertOk();

        $this->assertTrue(Hash::check('NewSecurePass!123', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_invalid_and_expired_password_reset_tokens_are_rejected(): void
    {
        config()->set('auth.passwords.users.expire', 1);
        $user = User::factory()->create(['email' => 'expired-reset@example.com']);
        $payload = [
            'email' => $user->email,
            'password' => 'NewSecurePass!123',
            'password_confirmation' => 'NewSecurePass!123',
        ];

        $this->postJson('/api/v1/auth/reset-password', [...$payload, 'token' => 'invalid'])->assertUnprocessable();

        $token = Password::createToken($user);
        $this->travel(2)->minutes();
        $this->postJson('/api/v1/auth/reset-password', [...$payload, 'token' => $token])->assertUnprocessable();
    }

    public function test_logout_revokes_only_the_current_persisted_token(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $current = $user->createToken('current', ['*']);
        $other = $user->createToken('other', ['*']);

        $this->withToken($current->plainTextToken)->postJson('/api/v1/auth/logout')->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $current->accessToken->id]);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $other->accessToken->id]);
    }

    public function test_registration_queues_verification_without_waiting_for_mail_transport(): void
    {
        config(['queue.default' => 'database', 'mail.default' => 'array']);
        $this->postJson('/api/v1/auth/register', ['name' => 'Queued', 'email' => 'queued@example.com', 'password' => 'SecurePass!123', 'password_confirmation' => 'SecurePass!123'])->assertCreated();

        $transport = app('mailer')->getSymfonyTransport();
        $this->assertCount(0, $transport->messages());
        $row = DB::table('jobs')->where('queue', 'default')->first();
        $this->assertNotNull($row);
        $job = unserialize(json_decode($row->payload, true)['data']['command']);
        $this->assertInstanceOf(SendQueuedNotifications::class, $job);
        $this->assertInstanceOf(VerifyEmail::class, $job->notification);
        $job->handle(app(ChannelManager::class));
        $this->assertCount(1, $transport->messages());
        $this->assertStringContainsString('signature=', $transport->messages()[0]->getOriginalMessage()->getHtmlBody());
    }

    public function test_queued_verification_skips_users_who_verified_before_delivery(): void
    {
        config(['queue.default' => 'database', 'mail.default' => 'array']);
        $user = User::factory()->unverified()->create();
        $user->sendEmailVerificationNotification();
        $row = DB::table('jobs')->first();
        $user->markEmailAsVerified();
        $job = unserialize(json_decode($row->payload, true)['data']['command']);
        $job->handle(app(ChannelManager::class));
        $this->assertCount(0, app('mailer')->getSymfonyTransport()->messages());
    }
}

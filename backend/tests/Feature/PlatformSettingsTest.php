<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlatformSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'superadmin']), ['*']);
    }

    public function test_settings_are_superadmin_only_and_scoped_tokens_cannot_write(): void
    {
        $this->getJson('/api/v1/management/settings')->assertUnauthorized();
        foreach (['user', 'admin', 'support', 'billing', 'viewer'] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role]), ['*']);
            $this->getJson('/api/v1/management/settings')->assertForbidden();
            $this->putJson('/api/v1/management/settings/stripe', ['version' => 0, 'enabled' => false])->assertForbidden();
            $this->postJson('/api/v1/management/settings/branding/logo')->assertForbidden();
            $this->deleteJson('/api/v1/management/settings/branding/logo', ['version' => 0])->assertForbidden();
        }
        Sanctum::actingAs(User::factory()->create(['role' => 'superadmin']), ['links:read']);
        $this->getJson('/api/v1/management/settings')->assertForbidden();
    }

    public function test_stripe_credentials_are_encrypted_redacted_and_retained_on_blank_save(): void
    {
        $this->owner();
        $secret = 'sk_test_'.str_repeat('a', 28);
        $webhook = 'whsec_'.str_repeat('b', 28);
        $response = $this->putJson('/api/v1/management/settings/stripe', ['version' => 0, 'enabled' => true, 'publishable_key' => 'pk_test_example', 'secret' => $secret, 'webhook_secret' => $webhook]);
        $response->assertOk()->assertJsonPath('data.stripe.values.secret_configured', true)->assertJsonMissingPath('data.stripe.values.secret');
        $this->assertStringNotContainsString($secret, $response->getContent());
        $this->assertStringNotContainsString($secret, DB::table('platform_settings')->value('payload'));
        $this->assertStringNotContainsString($secret, DB::table('admin_audit_logs')->value('changes'));
        $this->putJson('/api/v1/management/settings/stripe', ['version' => 1, 'enabled' => true, 'secret' => '', 'webhook_secret' => ''])->assertOk();
        $this->assertSame($secret, PlatformSetting::find('stripe')->payload['secret']);
        app(PlatformSettings::class)->applyRuntime();
        $this->assertSame($secret, config('services.stripe.secret'));
        $this->putJson('/api/v1/management/settings/stripe', ['version' => 1, 'enabled' => false])->assertConflict();
        $this->assertTrue(PlatformSetting::find('stripe')->payload['enabled']);
        $this->getJson('/api/v1/site-settings')->assertOk()->assertJsonMissingPath('data.stripe');
    }

    public function test_stripe_requires_credentials_and_matching_key_modes(): void
    {
        $this->owner();
        $this->putJson('/api/v1/management/settings/stripe', ['version' => 0, 'enabled' => true])->assertUnprocessable();
        $this->putJson('/api/v1/management/settings/stripe', ['version' => 0, 'enabled' => true, 'publishable_key' => 'pk_live_example', 'secret' => 'sk_test_example', 'webhook_secret' => 'whsec_example'])->assertUnprocessable();
    }

    public function test_untouched_settings_preserve_hosting_configuration_exactly(): void
    {
        $mail = config('mail');
        $stripe = config('services.stripe');
        app(PlatformSettings::class)->applyRuntime();
        $this->assertSame($mail, config('mail'));
        $this->assertSame($stripe, config('services.stripe'));
    }

    public function test_inherited_smtp_encryption_matches_laravel_port_inference(): void
    {
        config(['mail.mailers.smtp.port' => 465, 'mail.mailers.smtp.scheme' => null]);
        $settings = new PlatformSettings;
        $this->assertSame('ssl', $settings->values('smtp')['encryption']);
        config(['mail.mailers.smtp.port' => 587]);
        $this->assertSame('tls', (new PlatformSettings)->values('smtp')['encryption']);
        config(['mail.mailers.smtp.port' => 465, 'mail.mailers.smtp.scheme' => 'smtp']);
        $this->assertSame('tls', (new PlatformSettings)->values('smtp')['encryption']);
    }

    public function test_smtp_saved_values_override_runtime_without_returning_password(): void
    {
        $this->owner();
        $data = ['version' => 0, 'enabled' => true, 'host' => 'smtp.example.test', 'port' => 465, 'encryption' => 'ssl', 'username' => 'sender@example.test', 'password' => 'private-smtp-value', 'from_address' => 'sender@example.test', 'from_name' => 'Example'];
        $this->putJson('/api/v1/management/settings/smtp', $data)->assertOk()->assertJsonMissingPath('data.smtp.values.password');
        app(PlatformSettings::class)->applyRuntime();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('private-smtp-value', config('mail.mailers.smtp.password'));
        $data['version'] = 1;
        $data['password'] = '';
        $data['enabled'] = false;
        $this->putJson('/api/v1/management/settings/smtp', $data)->assertOk();
        app(PlatformSettings::class)->applyRuntime();
        $this->assertSame('log', config('mail.default'));
        $this->assertSame('private-smtp-value', PlatformSetting::find('smtp')->payload['password']);
        $this->getJson('/api/v1/site-settings')->assertJsonMissingPath('data.smtp');
    }

    public function test_branding_upload_is_reencoded_public_and_reversible_without_deleting_history(): void
    {
        Storage::fake('local');
        $this->owner();
        $response = $this->post('/api/v1/management/settings/branding/logo', ['version' => 0, 'image' => UploadedFile::fake()->image('logo.png', 600, 200)]);
        $response->assertOk();
        $file = PlatformSetting::find('branding')->payload['logo'];
        Storage::disk('local')->assertExists('site-assets/'.$file);
        $this->get('/api/v1/site-assets/'.$file)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->getJson('/api/v1/site-settings')->assertJsonPath('data.logo_url', url('/api/v1/site-assets/'.$file));
        $this->deleteJson('/api/v1/management/settings/branding/logo', ['version' => 1])->assertOk();
        $this->getJson('/api/v1/site-settings')->assertJsonPath('data.logo_url', null);
        Storage::disk('local')->assertExists('site-assets/'.$file);
        $this->post('/api/v1/management/settings/branding/logo', ['version' => 2, 'image' => UploadedFile::fake()->create('bad.svg', 1, 'image/svg+xml')])->assertUnprocessable();
    }

    public function test_site_details_public_payload_contains_only_approved_fields(): void
    {
        $this->owner();
        $this->putJson('/api/v1/management/settings/site', ['version' => 0, 'name' => 'My Site', 'tagline' => 'Hello', 'support_email' => 'help@example.test', 'abuse_email' => 'abuse@example.test', 'phone' => '+880 123', 'address' => 'Dhaka', 'copyright' => 'Example'])->assertOk();
        $this->getJson('/api/v1/site-settings')->assertOk()->assertJsonPath('data.name', 'My Site')->assertJsonPath('data.support_email', 'help@example.test')->assertJsonMissingPath('data.password');
    }
}

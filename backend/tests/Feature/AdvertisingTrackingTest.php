<?php

namespace Tests\Feature;

use App\Models\CustomerTrackingSetting;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\User;
use App\Services\BioDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdvertisingTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function entries(int $count = 1): array
    {
        return array_map(fn ($i) => ['name' => 'Pixel '.$i, 'provider' => 'meta', 'tag_id' => '1234567890'.$i, 'enabled' => true], range(1, $count));
    }

    private function owner(string $role = 'user'): User
    {
        $user = User::factory()->create(['role' => $role]);
        Sanctum::actingAs($user, ['*']);

        return $user;
    }

    public function test_customers_have_tier_limits_and_cannot_edit_other_accounts_or_site_tracking(): void
    {
        $user = $this->owner();
        $this->getJson('/api/v1/tracking-settings')->assertOk()->assertJsonPath('data.limit', 1);
        $this->putJson('/api/v1/tracking-settings', ['version' => 0, 'enabled' => true, 'entries' => $this->entries(2)])->assertUnprocessable();
        $this->putJson('/api/v1/tracking-settings', ['version' => 0, 'enabled' => true, 'entries' => $this->entries(), 'user_id' => 999])->assertOk();
        $this->assertDatabaseHas('customer_tracking_settings', ['user_id' => $user->id, 'version' => 1]);
        $this->putJson('/api/v1/tracking-settings', ['version' => 0, 'enabled' => false, 'entries' => []])->assertConflict();
        $other = $this->owner();
        $this->getJson('/api/v1/tracking-settings')->assertJsonCount(0, 'data.values.entries');
        $this->putJson('/api/v1/management/settings/tracking', ['version' => 0, 'enabled' => true, 'entries' => $this->entries()])->assertForbidden();
        Sanctum::actingAs($other, ['links:read']);
        $this->getJson('/api/v1/tracking-settings')->assertForbidden();
    }

    public function test_only_superadmin_can_set_site_custom_head_and_body_code(): void
    {
        $head = "<script>window.dataLayer=window.dataLayer||[];</script>";
        $body = '<noscript><iframe src="https://data.example.test/ns.html?id=GTM-ABC1234"></iframe></noscript>';
        $payload = ['version' => 0, 'enabled' => true, 'entries' => [], 'custom_head' => $head, 'custom_body' => $body, 'custom_consent' => false, 'custom_domains' => ['Data.Example.test', '*.example.test']];
        $user = $this->owner();
        $this->putJson('/api/v1/management/settings/tracking', $payload)->assertForbidden();
        // Customer tracking ignores the site-only keys entirely.
        $this->putJson('/api/v1/tracking-settings', [...$payload, 'entries' => $this->entries()])->assertOk();
        $this->assertArrayNotHasKey('custom_head', CustomerTrackingSetting::find($user->id)->payload);
        $this->getJson('/api/v1/site-settings')->assertOk()->assertJsonPath('data.custom_code', null);

        $this->owner('superadmin');
        $this->putJson('/api/v1/management/settings/tracking', [...$payload, 'custom_domains' => ['https://bad.example/path']])->assertUnprocessable();
        $this->putJson('/api/v1/management/settings/tracking', [...$payload, 'custom_head' => str_repeat('a', 20001)])->assertUnprocessable();
        $this->putJson('/api/v1/management/settings/tracking', $payload)->assertOk()->assertJsonPath('data.tracking.values.custom_head', $head);
        $this->getJson('/api/v1/site-settings')->assertOk()
            ->assertJsonPath('data.custom_code.head', $head)->assertJsonPath('data.custom_code.body', $body)
            ->assertJsonPath('data.custom_code.consent', false)->assertJsonPath('data.custom_code.domains', ['data.example.test', '*.example.test']);
        // Saving without the custom keys clears the code; the master switch also turns it off.
        $this->putJson('/api/v1/management/settings/tracking', [...$payload, 'version' => 1, 'enabled' => false])->assertOk();
        $this->getJson('/api/v1/site-settings')->assertJsonPath('data.custom_code', null);
        $this->putJson('/api/v1/management/settings/tracking', ['version' => 2, 'enabled' => true, 'entries' => []])->assertOk();
        $this->getJson('/api/v1/site-settings')->assertJsonPath('data.custom_code', null);
    }

    public function test_only_superadmin_can_add_site_tag_manager_and_invalid_ids_are_rejected(): void
    {
        $this->owner();
        $entry = ['name' => 'Container', 'provider' => 'google_tag_manager', 'tag_id' => 'GTM-ABC1234', 'enabled' => true];
        $this->putJson('/api/v1/tracking-settings', ['version' => 0, 'enabled' => true, 'entries' => [$entry]])->assertUnprocessable();
        $this->owner('superadmin');
        $this->putJson('/api/v1/management/settings/tracking', ['version' => 0, 'enabled' => true, 'entries' => [$entry]])->assertOk();
        $this->getJson('/api/v1/site-settings')->assertJsonPath('data.tracking.entries.0.tag_id', 'GTM-ABC1234')->assertJsonMissingPath('data.tracking.entries.0.name');
        $entry['tag_id'] = '"><script>alert(1)</script>';
        $this->putJson('/api/v1/management/settings/tracking', ['version' => 1, 'enabled' => true, 'entries' => [$entry]])->assertUnprocessable();
        $duplicates = [$this->entries()[0], $this->entries()[0]];
        $this->putJson('/api/v1/management/settings/tracking', ['version' => 1, 'enabled' => true, 'entries' => $duplicates])->assertUnprocessable();
    }

    public function test_bio_payload_obeys_downgrades_and_expires_entitlements_outside_the_page_cache(): void
    {
        config(['bio.enabled' => true]);
        $user = $this->owner();
        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $subscription = Subscription::create(['user_id' => $user->id, 'plan_id' => $plan->id, 'status' => 'active', 'interval' => 'month', 'amount' => 1200, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);
        $this->getJson('/api/v1/tracking-settings')->assertJsonPath('data.limit', 5);
        $this->putJson('/api/v1/tracking-settings', ['version' => 0, 'enabled' => true, 'entries' => $this->entries(3)])->assertOk();
        $this->postJson('/api/v1/bio-page', ['username' => 'trackingtest'])->assertCreated();
        $doc = app(BioDocument::class)->empty();
        $doc['profile']['name'] = 'Test';
        $doc['blocks'][] = ['id' => (string) Str::uuid(), 'type' => 'link', 'visible' => true, 'order' => 0, 'data' => ['title' => 'Example', 'url' => 'https://example.com']];
        $this->patchJson('/api/v1/bio-page', ['draft_version' => 1, 'document' => $doc])->assertOk();
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 2])->assertOk();
        $this->getJson('/api/v1/public/bio-pages/trackingtest')->assertOk()->assertJsonCount(3, 'data.tracking.entries');
        $subscription->update(['ends_at' => now()->subMinute()]);
        $this->getJson('/api/v1/public/bio-pages/trackingtest')->assertOk()->assertJsonCount(1, 'data.tracking.entries');
        Plan::where('is_default', true)->update(['tracking_limit' => 0]);
        $this->getJson('/api/v1/public/bio-pages/trackingtest')->assertOk()->assertJsonPath('data.tracking.enabled', false);
        $this->assertCount(3, CustomerTrackingSetting::find($user->id)->payload['entries']);
    }

    public function test_feed_reflects_current_public_prices_and_escapes_data(): void
    {
        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $plan->update(['name' => 'Pro & Team <Package>', 'monthly_price' => 3456]);
        $response = $this->get('/api/v1/package-feed.xml')->assertOk();
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $this->assertStringContainsString('Pro &amp; Team &lt;Package&gt;', $response->getContent());
        $this->assertStringContainsString('34.56 USD', $response->getContent());
        $etag = $response->headers->get('ETag');
        $this->withHeader('If-None-Match', $etag)->get('/api/v1/package-feed.xml')->assertStatus(304);
        $this->flushHeaders();
        $plan->update(['monthly_price' => 5678]);
        $this->get('/api/v1/package-feed.xml')->assertSee('56.78 USD', false);
        $plan->update(['is_public' => false]);
        $this->get('/api/v1/package-feed.xml')->assertDontSee('247bd-plan-'.$plan->id.'-month', false);
        $plan->update(['is_public' => true, 'name' => '=SUM(1)']);
        $this->get('/api/v1/package-feed.csv')->assertOk()->assertSee("'=SUM(1)", false);
        PlatformSetting::create(['section' => 'feed', 'version' => 1, 'payload' => ['enabled' => false, 'include_free' => true]]);
        $this->get('/api/v1/package-feed.xml')->assertNotFound();
    }

    public function test_verified_purchase_uses_only_the_authenticated_users_paid_checkout(): void
    {
        config(['services.stripe.enabled' => true, 'services.stripe.secret' => 'sk_test_mock', 'services.stripe.webhook_secret' => 'whsec_mock']);
        $user = $this->owner();
        $user->forceFill(['stripe_customer_id' => 'cus_owned'])->save();
        DB::table('billing_checkouts')->insert(['user_id' => $user->id, 'price_id' => 'price_test', 'request_key' => Str::uuid(), 'session_id' => 'cs_owned', 'expires_at' => now()->addHour()]);
        $session = ['id' => 'cs_owned', 'customer' => 'cus_owned', 'client_reference_id' => (string) $user->id, 'mode' => 'subscription', 'status' => 'complete', 'payment_status' => 'paid', 'amount_total' => 1999, 'currency' => 'usd'];
        Http::fake(['api.stripe.com/*' => Http::sequence()->push($session)->push([...$session, 'payment_status' => 'unpaid'])->push([...$session, 'customer' => 'cus_other'])]);
        $response = $this->getJson('/api/v1/billing/receipt')->assertOk()->assertJsonPath('data.verified', true)->assertJsonPath('data.value', 19.99)->assertJsonPath('data.currency', 'USD');
        $this->assertStringNotContainsString('cs_owned', $response->getContent());
        $this->getJson('/api/v1/billing/receipt')->assertJsonPath('data', null);
        $this->getJson('/api/v1/billing/receipt')->assertForbidden();
        $this->owner();
        $this->getJson('/api/v1/billing/receipt')->assertJsonPath('data', null);
    }

    public function test_plan_defaults_are_automatic_and_explicit_overrides_are_respected(): void
    {
        $this->assertSame(1, (new Plan(['slug' => 'free']))->tracking_limit);
        $this->assertSame(5, (new Plan(['slug' => 'pro']))->tracking_limit);
        $this->assertSame(20, (new Plan(['slug' => 'premium']))->tracking_limit);
        $this->assertSame(0, (new Plan(['slug' => 'premium', 'tracking_limit' => 0]))->tracking_limit);
        $this->assertTrue((new Plan(['slug' => 'premium']))->tracking_limit_automatic);
        $this->assertFalse((new Plan(['slug' => 'premium', 'tracking_limit' => 7]))->tracking_limit_automatic);
    }

    public function test_customer_google_ads_conversion_is_scoped_to_their_bio_clicks(): void
    {
        $this->owner();
        $entry = ['name' => 'Bio Ads', 'provider' => 'google_ads', 'tag_id' => 'AW-123456789', 'enabled' => true, 'conversion_label' => 'click_label', 'conversion_event' => 'bio_link_click'];
        $this->putJson('/api/v1/tracking-settings', ['version' => 0, 'enabled' => true, 'entries' => [$entry]])->assertOk()->assertJsonPath('data.values.entries.0.conversion_event', 'bio_link_click');
        $entry['conversion_event'] = 'purchase';
        $this->putJson('/api/v1/tracking-settings', ['version' => 1, 'enabled' => true, 'entries' => [$entry]])->assertUnprocessable();
    }
}

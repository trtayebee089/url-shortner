<?php

namespace Tests\Feature;

use App\Jobs\RecordBioEvent;
use App\Models\BioPage;
use App\Models\BioPageRevision;
use App\Models\User;
use App\Services\BioDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BioPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['bio.enabled' => true, 'bio.hash_key' => str_repeat('b', 64)]);
    }

    private function login(array $abilities = ['*'], array $attributes = []): User
    {
        $user = User::factory()->create(['email_verified_at' => now(), ...$attributes]);
        Sanctum::actingAs($user, $abilities);

        return $user;
    }

    private function setupPage(): array
    {
        $this->login();
        $this->postJson('/api/v1/bio-page', ['username' => 'Fahim'])->assertCreated();
        $doc = app(BioDocument::class)->empty();
        $doc['profile']['name'] = 'ফাহিম';
        $doc['profile']['bio'] = 'আমার সকল লিংক';
        $doc['blocks'][] = ['id' => (string) Str::uuid(), 'type' => 'link', 'visible' => true, 'order' => 0, 'data' => ['title' => 'Website', 'url' => 'https://example.com/original?x=1#part']];
        $this->patchJson('/api/v1/bio-page', ['draft_version' => 1, 'document' => $doc])->assertOk()->assertJsonPath('data.draft_version', 2);

        return $doc;
    }

    public function test_email_sign_up_follows_the_plan_and_collects_exports_and_forwards_subscribers(): void
    {
        $owner = $this->login();
        $this->postJson('/api/v1/bio-page', ['username' => 'Fahim'])->assertCreated()->assertJsonPath('data.email_collection', false);
        $doc = app(BioDocument::class)->empty();
        $doc['profile']['name'] = 'Fahim';
        $doc['blocks'][] = ['id' => (string) Str::uuid(), 'type' => 'email', 'visible' => true, 'order' => 0, 'data' => ['title' => 'Join my list', 'button' => 'Subscribe']];
        $doc['blocks'][] = ['id' => (string) Str::uuid(), 'type' => 'link', 'visible' => true, 'order' => 1, 'data' => ['title' => 'Website', 'url' => 'https://example.com/']];
        $this->patchJson('/api/v1/bio-page', ['draft_version' => 1, 'document' => $doc])->assertOk();
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 2])->assertOk();

        // On the free plan the form is hidden and nothing can be collected.
        $this->getJson('/api/v1/public/bio-pages/fahim')->assertOk()->assertJsonCount(1, 'data.document.blocks')->assertJsonPath('data.document.blocks.0.type', 'link')->assertJsonPath('data.branding', true);
        $this->postJson('/api/v1/public/bio-pages/fahim/subscribers', ['email' => 'fan@example.test'])->assertNotFound();
        $this->getJson('/api/v1/bio-page/subscribers')->assertOk()->assertJsonPath('meta.allowed', false);
        $this->putJson('/api/v1/bio-page/subscribers/webhook', ['webhook_url' => null])->assertForbidden();

        \App\Models\Subscription::create(['user_id' => $owner->id, 'plan_id' => \App\Models\Plan::where('slug', 'pro')->value('id'), 'status' => 'active', 'interval' => 'month', 'amount' => 900, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);
        $this->getJson('/api/v1/public/bio-pages/fahim')->assertOk()->assertJsonPath('data.document.blocks.0.type', 'email')->assertJsonPath('data.branding', false);
        $this->getJson('/api/v1/bio-page')->assertOk()->assertJsonPath('data.email_collection', true);

        // Webhooks must be public HTTPS addresses.
        $this->app->bind(\App\Services\SubscriberWebhook::class, fn () => new class extends \App\Services\SubscriberWebhook
        {
            protected function resolve(string $host): array
            {
                return $host === 'hooks.example.test' ? ['93.184.216.34'] : ($host === 'inside.example.test' ? ['10.0.0.5'] : []);
            }
        });
        foreach (['http://hooks.example.test/in', 'https://127.0.0.1/in', 'https://inside.example.test/in', 'https://missing.example.test/in', 'https://user:pw@hooks.example.test/in'] as $bad) {
            $this->putJson('/api/v1/bio-page/subscribers/webhook', ['webhook_url' => $bad])->assertUnprocessable();
        }
        $this->putJson('/api/v1/bio-page/subscribers/webhook', ['webhook_url' => 'https://hooks.example.test/in'])->assertOk();
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        \Illuminate\Support\Facades\Http::fake(['hooks.example.test/*' => \Illuminate\Support\Facades\Http::response('ok')]);

        $this->postJson('/api/v1/public/bio-pages/fahim/subscribers', ['email' => 'not-an-email'])->assertUnprocessable();
        $this->postJson('/api/v1/public/bio-pages/fahim/subscribers', ['email' => 'bot@example.test', 'website' => 'https://spam.test'])->assertCreated();
        $this->postJson('/api/v1/public/bio-pages/fahim/subscribers', ['email' => 'Fan@Example.test'])->assertCreated();
        $this->postJson('/api/v1/public/bio-pages/fahim/subscribers', ['email' => 'fan@example.test'])->assertCreated();
        $this->assertSame(['fan@example.test'], DB::table('bio_subscribers')->pluck('email')->all());
        // After-response callbacks pile up across requests inside one test, so only the content is checked, not the count.
        \Illuminate\Support\Facades\Http::assertSent(fn ($request) => $request->url() === 'https://hooks.example.test/in' && $request['event'] === 'subscriber.created' && $request['email'] === 'fan@example.test' && $request['page'] === 'fahim');

        $list = $this->getJson('/api/v1/bio-page/subscribers')->assertOk()->assertJsonPath('data.total', 1)->assertJsonPath('data.data.0.email', 'fan@example.test')->assertJsonPath('meta.webhook_url', 'https://hooks.example.test/in');
        $this->assertStringContainsString('fan@example.test', $this->get('/api/v1/bio-page/subscribers/export?format=csv')->assertOk()->getContent());
        $this->get('/api/v1/bio-page/subscribers/export?format=xlsx')->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $id = $list->json('data.data.0.id');

        // Another customer cannot read or remove this list.
        $this->login();
        $this->getJson('/api/v1/bio-page/subscribers')->assertOk()->assertJsonPath('data', null);
        $this->deleteJson('/api/v1/bio-page/subscribers/'.$id)->assertNotFound();
        Sanctum::actingAs($owner, ['*']);
        $this->deleteJson('/api/v1/bio-page/subscribers/'.$id)->assertOk();
        $this->assertDatabaseCount('bio_subscribers', 0);
    }

    public function test_username_rules_reservations_and_case_insensitive_claims(): void
    {
        $this->login();
        foreach (['ab', '-name', 'name_', 'a.b', 'বাংলা', 'admin', 'dashboard'] as $name) {
            $this->getJson('/api/v1/bio-usernames/'.urlencode($name).'/availability')->assertUnprocessable();
        }
        $this->getJson('/api/v1/bio-usernames/Fahim/availability')->assertOk()->assertJsonPath('data.username', 'fahim')->assertJsonPath('data.available', true);
        $this->postJson('/api/v1/bio-page', ['username' => 'Fahim'])->assertCreated();
        $this->postJson('/api/v1/bio-page', ['username' => 'second'])->assertConflict();
        $this->login();
        $this->postJson('/api/v1/bio-page', ['username' => 'FAHIM'])->assertConflict();
        $this->assertDatabaseCount('bio_pages', 1);
    }

    public function test_database_constraints_enforce_claim_and_single_page(): void
    {
        $doc = $this->setupPage();
        $other = User::factory()->create();
        $insert = ['user_id' => $other->id, 'username' => 'fahim', 'draft_document' => json_encode($doc)];
        $this->assertSame(0, DB::table('bio_pages')->insertOrIgnore($insert));
        $insert['username'] = 'other';
        $insert['user_id'] = BioPage::first()->user_id;
        $this->assertSame(0, DB::table('bio_pages')->insertOrIgnore($insert));
    }

    public function test_draft_isolation_publish_idempotency_and_unpublish(): void
    {
        $doc = $this->setupPage();
        $this->getJson('/api/v1/public/bio-pages/fahim')->assertNotFound();
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 2])->assertOk();
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 2])->assertOk();
        $this->assertDatabaseCount('bio_page_revisions', 1);
        $public = $this->getJson('/api/v1/public/bio-pages/fahim')->assertOk();
        $public->assertJsonMissingPath('data.user_id')->assertJsonMissingPath('data.draft_document')->assertJsonPath('data.document.profile.name', 'ফাহিম');
        $key = $doc['blocks'][0]['id'];
        $this->get('/@fahim/out/'.$key.'?url=https://evil.example')->assertRedirect('https://example.com/original?x=1#part')->assertCookieMissing(config('session.cookie'));
        $doc['blocks'][0]['data']['url'] = 'https://example.com/new';
        $this->patchJson('/api/v1/bio-page', ['draft_version' => 2, 'document' => $doc])->assertOk();
        $this->patchJson('/api/v1/bio-page', ['draft_version' => 2, 'document' => $doc])->assertConflict();
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 2])->assertConflict();
        $this->get('/@fahim/out/'.$key)->assertRedirect('https://example.com/original?x=1#part');
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 3])->assertOk();
        $this->get('/@fahim/out/'.$key)->assertRedirect('https://example.com/new');
        $this->postJson('/api/v1/bio-page/unpublish')->assertOk();
        $this->getJson('/api/v1/public/bio-pages/fahim')->assertNotFound();
        $this->get('/@fahim/out/'.$key)->assertNotFound();
        $this->assertDatabaseCount('bio_page_revisions', 2);
    }

    public function test_revision_model_rejects_mutation(): void
    {
        $this->setupPage();
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 2])->assertOk();
        $this->expectException(\LogicException::class);
        BioPageRevision::first()->update(['document' => []]);
    }

    public function test_account_and_token_boundaries(): void
    {
        $this->setupPage();
        $this->login(['links:read', 'links:write']);
        $this->getJson('/api/v1/bio-page')->assertForbidden();
        $this->login();
        $this->getJson('/api/v1/bio-page')->assertOk()->assertJsonPath('data', null);
        $this->patchJson('/api/v1/bio-page', ['user_id' => 1])->assertNotFound();
        $this->login(['*'], ['email_verified_at' => null]);
        $this->postJson('/api/v1/bio-page', ['username' => 'unverified'])->assertForbidden();
        $this->login(['*'], ['status' => 'disabled']);
        $this->getJson('/api/v1/bio-page')->assertForbidden();
    }

    public function test_unsafe_documents_unknown_versions_and_retired_keys(): void
    {
        $doc = $this->setupPage();
        $bad = $doc;
        $bad['schema_version'] = 2;
        $this->patchJson('/api/v1/bio-page', ['draft_version' => 2, 'document' => $bad])->assertUnprocessable();
        $bad = $doc;
        $bad['blocks'][0]['data']['url'] = 'javascript:alert(1)';
        $this->patchJson('/api/v1/bio-page', ['draft_version' => 2, 'document' => $bad])->assertUnprocessable();
        $bad = $doc;
        $bad['blocks'] = [];
        $this->patchJson('/api/v1/bio-page', ['draft_version' => 2, 'document' => $bad])->assertOk();
        $this->patchJson('/api/v1/bio-page', ['draft_version' => 3, 'document' => $doc])->assertUnprocessable();
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 3])->assertUnprocessable();
    }

    public function test_page_events_are_private_idempotent_and_day_scoped(): void
    {
        $doc = $this->setupPage();
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 2])->assertOk();
        // Another authenticated visitor is not the owner.
        $owner = auth()->user();
        $this->login();
        $this->withHeader('User-Agent', 'Mobile Safari')->postJson('/api/v1/public/bio-pages/fahim/views')->assertAccepted();
        $this->withHeader('User-Agent', 'Mobile Safari')->postJson('/api/v1/public/bio-pages/fahim/views')->assertAccepted();
        $this->get('/@fahim/out/'.$doc['blocks'][0]['id'])->assertRedirect();
        $this->assertDatabaseCount('bio_page_events', 2);
        $event = (array) DB::table('bio_page_events')->first();
        unset($event['id']);
        (new RecordBioEvent($event))->handle();
        $this->assertDatabaseCount('bio_page_events', 2);
        $this->assertDatabaseHas('bio_page_daily_stats', ['views' => 1, 'clicks' => 1]);
        Sanctum::actingAs($owner, ['*']);
        $this->getJson('/api/v1/bio-page/analytics?days=7')->assertOk()->assertJsonPath('data.views', 1)->assertJsonPath('data.clicks', 1)->assertJsonPath('data.engagement_rate', 100);
        $this->assertArrayNotHasKey('ip', $event);
        $this->assertSame(64, strlen($event['visitor_hash']));
    }

    public function test_upload_validation_reencoding_and_published_avatar_isolation(): void
    {
        Storage::fake('local');
        $this->setupPage();
        $this->postJson('/api/v1/bio-page/avatar', ['draft_version' => 2, 'avatar' => UploadedFile::fake()->create('evil.svg', 2, 'image/svg+xml')])->assertUnprocessable();
        $response = $this->postJson('/api/v1/bio-page/avatar', ['draft_version' => 2, 'avatar' => UploadedFile::fake()->image('avatar.png', 100, 100)])->assertOk();
        $path = $response->json('data.avatar');
        Storage::disk('local')->assertExists($path);
        $this->assertSame('image/webp', (new \finfo(FILEINFO_MIME_TYPE))->buffer(Storage::disk('local')->get($path)));
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 3])->assertOk();
        $this->deleteJson('/api/v1/bio-page/avatar', ['draft_version' => 3])->assertOk();
        $this->getJson('/api/v1/public/bio-pages/fahim')->assertJsonPath('data.document.profile.avatar', $path);
        $this->get('/api/v1/public/bio-avatars/'.basename($path))->assertOk();
    }

    public function test_reports_suspension_restore_and_account_disable_revoke_cached_pages(): void
    {
        $doc = $this->setupPage();
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 2])->assertOk();
        $this->getJson('/api/v1/public/bio-pages/fahim')->assertOk();
        $this->postJson('/api/v1/abuse-reports', ['bio_username' => 'fahim', 'reason' => 'spam'])->assertCreated();
        $this->postJson('/api/v1/abuse-reports', ['bio_username' => 'fahim', 'reason' => 'spam'])->assertAccepted();
        $this->postJson('/api/v1/abuse-reports', ['bio_username' => 'fahim', 'short_code' => 'anything', 'reason' => 'spam'])->assertUnprocessable();
        $page = BioPage::first();
        $owner = auth()->user();
        $this->login(['*'], ['role' => 'admin']);
        $this->patchJson('/api/v1/admin/bio-pages/'.$page->id, ['action' => 'suspend', 'reason' => 'Reported spam'])->assertOk();
        $this->getJson('/api/v1/public/bio-pages/fahim')->assertGone();
        $this->get('/@fahim/out/'.$doc['blocks'][0]['id'])->assertGone();
        Sanctum::actingAs($owner, ['*']);
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 2])->assertForbidden();
        $this->login(['*'], ['role' => 'admin']);
        $this->patchJson('/api/v1/admin/bio-pages/'.$page->id, ['action' => 'restore', 'reason' => 'Reviewed'])->assertOk();
        $this->getJson('/api/v1/public/bio-pages/fahim')->assertNotFound();
        Sanctum::actingAs($owner, ['*']);
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 2])->assertOk();
        $this->getJson('/api/v1/public/bio-pages/fahim')->assertOk();
        $owner->update(['status' => 'disabled']);
        $this->assertFalse(Cache::has('bio:'.$page->id.':'.$page->fresh()->published_revision_id));
        $this->getJson('/api/v1/public/bio-pages/fahim')->assertNotFound();
        $this->assertDatabaseCount('admin_audit_logs', 2);
    }

    public function test_flag_and_queue_outage_do_not_break_shortener_or_navigation(): void
    {
        $doc = $this->setupPage();
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 2])->assertOk();
        Bus::shouldReceive('dispatch')->andThrow(new \RuntimeException('Offline'));
        $this->get('/@fahim/out/'.$doc['blocks'][0]['id'])->assertRedirect();
        config(['bio.enabled' => false]);
        $this->getJson('/api/v1/public/bio-pages/fahim')->assertStatus(503);
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 2])->assertStatus(503);
    }

    public function test_hidden_actions_bots_heads_and_owner_views_are_excluded(): void
    {
        $doc = $this->setupPage();
        $hidden = ['id' => (string) Str::uuid(), 'type' => 'link', 'order' => 1, 'visible' => false, 'data' => ['title' => 'Secret hidden title', 'url' => 'https://example.com/hidden']];
        $doc['blocks'][] = $hidden;
        $this->patchJson('/api/v1/bio-page', ['draft_version' => 2, 'document' => $doc])->assertOk();
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 3])->assertOk();
        $this->getJson('/api/v1/public/bio-pages/fahim')->assertOk()->assertJsonCount(1, 'data.document.blocks');
        $this->get('/@fahim/out/'.$hidden['id'])->assertNotFound();
        $this->postJson('/api/v1/public/bio-pages/fahim/views')->assertAccepted();
        $this->assertDatabaseCount('bio_page_events', 0);
        $this->head('/@fahim/out/'.$doc['blocks'][0]['id'])->assertRedirect();
        $this->withHeader('User-Agent', 'Googlebot')->get('/@fahim/out/'.$doc['blocks'][0]['id'])->assertRedirect();
        $this->assertDatabaseCount('bio_page_events', 0);
    }

    public function test_retention_preserves_daily_aggregates_and_applies_dhaka_day(): void
    {
        $doc = $this->setupPage();
        $this->postJson('/api/v1/bio-page/publish', ['draft_version' => 2])->assertOk();
        $this->travelTo(now('UTC')->setTime(19, 30));
        $this->login();
        $this->postJson('/api/v1/public/bio-pages/fahim/views')->assertAccepted();
        $this->assertDatabaseHas('bio_page_events', ['stat_date' => now('Asia/Dhaka')->toDateString()]);
        $this->travel(32)->days();
        $this->artisan('bio:prune')->assertSuccessful();
        $this->assertDatabaseCount('bio_page_events', 0);
        $this->assertDatabaseCount('bio_page_daily_visitors', 0);
        $this->assertDatabaseHas('bio_page_daily_stats', ['views' => 1]);
    }

    public function test_unsafe_colors_and_avatar_path_spoofing_are_rejected(): void
    {
        $doc = $this->setupPage();
        $doc['appearance']['text'] = $doc['appearance']['background'];
        $this->patchJson('/api/v1/bio-page', ['draft_version' => 2, 'document' => $doc])->assertUnprocessable();
        $doc = app(BioDocument::class)->empty();
        $doc['profile']['avatar'] = 'bio-avatars/'.Str::uuid().'.webp';
        $this->patchJson('/api/v1/bio-page', ['draft_version' => 2, 'document' => $doc])->assertUnprocessable();
    }

    public function test_custom_domain_follows_the_plan_and_is_attached_through_the_hosting_provider(): void
    {
        $owner = $this->login();
        $this->postJson('/api/v1/bio-page', ['username' => 'Fahim'])->assertCreated();
        $this->getJson('/api/v1/bio-page/domain')->assertOk()->assertJsonPath('data.allowed', false)->assertJsonPath('data.domain', null);
        $this->postJson('/api/v1/bio-page/domain', ['domain' => 'links.example.com'])->assertForbidden();

        // A fresh database has no Premium plan, so the top feature set is given to Pro here.
        \App\Models\Plan::where('slug', 'pro')->firstOrFail()->update(['comparison_features' => \App\Services\PricingCatalog::defaults('premium')]);
        \App\Models\Subscription::create(['user_id' => $owner->id, 'plan_id' => \App\Models\Plan::where('slug', 'pro')->value('id'), 'status' => 'active', 'interval' => 'month', 'amount' => 1900, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);
        // Until the operator connects the hosting account, nothing can be added.
        $this->getJson('/api/v1/bio-page/domain')->assertOk()->assertJsonPath('data.allowed', true)->assertJsonPath('data.available', false);
        $this->postJson('/api/v1/bio-page/domain', ['domain' => 'links.example.com'])->assertStatus(503);

        \App\Models\PlatformSetting::updateOrCreate(['section' => 'hosting'], ['payload' => ['enabled' => true, 'api_token' => 'secret-token', 'username' => 'u1', 'website' => '247.bd', 'dns_target' => '203.0.113.10'], 'version' => 1]);
        $parked = [];
        \Illuminate\Support\Facades\Http::fake([
            'developers.hostinger.com/api/hosting/v1/domains/verify-ownership' => \Illuminate\Support\Facades\Http::sequence()
                ->push(['domain' => 'links.example.com', 'is_accessible' => false, 'txt_to_verify' => 'links.example.com=abc123'])
                ->push(['domain' => 'links.example.com', 'is_accessible' => false, 'txt_to_verify' => 'links.example.com=abc123'])
                ->push(['domain' => 'links.example.com', 'is_accessible' => true]),
            'developers.hostinger.com/api/hosting/v1/accounts/u1/websites/247.bd/parked-domains*' => function ($request) use (&$parked) {
                if ($request->method() === 'POST') {
                    $parked[] = ['domain' => $request['parked_domain']];
                }
                if ($request->method() === 'DELETE') {
                    $parked = [];
                }

                return \Illuminate\Support\Facades\Http::response($request->method() === 'GET' ? $parked : []);
            },
        ]);

        foreach (['247.bd', 'app.247.bd', 'localhost', 'not a domain', '203.0.113.10'] as $bad) {
            $this->postJson('/api/v1/bio-page/domain', ['domain' => $bad])->assertUnprocessable();
        }
        $this->postJson('/api/v1/bio-page/domain', ['domain' => 'https://WWW.Links.Example.com/'])->assertCreated()
            ->assertJsonPath('data.domain.name', 'links.example.com')->assertJsonPath('data.domain.status', 'pending')
            ->assertJsonPath('data.domain.txt_record', 'links.example.com=abc123')->assertJsonPath('data.dns.type', 'A')->assertJsonPath('data.dns.target', '203.0.113.10');
        $this->postJson('/api/v1/bio-page/domain', ['domain' => 'other.example.com'])->assertStatus(409);
        $this->getJson('/api/v1/public/bio-domains/links.example.com')->assertNotFound();
        Cache::flush();

        // DNS not in place yet: nothing is attached.
        $this->postJson('/api/v1/bio-page/domain/check')->assertOk()->assertJsonPath('data.domain.status', 'pending');
        $this->assertSame([], $parked);
        $this->postJson('/api/v1/bio-page/domain/check')->assertOk()->assertJsonPath('data.domain.status', 'active');
        $this->assertSame([['domain' => 'links.example.com']], $parked);
        \Illuminate\Support\Facades\Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer secret-token'));
        $this->getJson('/api/v1/public/bio-domains/LINKS.example.com')->assertOk()->assertJsonPath('data.username', 'fahim');
        $this->assertSame('active', DB::table('bio_domains')->value('status'));
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'bio_domain.activated']);

        // Another customer cannot claim the same domain.
        $other = $this->login();
        \App\Models\Subscription::create(['user_id' => $other->id, 'plan_id' => \App\Models\Plan::where('slug', 'pro')->value('id'), 'status' => 'active', 'interval' => 'month', 'amount' => 1900, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);
        $this->postJson('/api/v1/bio-page', ['username' => 'second'])->assertCreated();
        \Illuminate\Support\Facades\Http::fake(['developers.hostinger.com/api/hosting/v1/domains/verify-ownership' => \Illuminate\Support\Facades\Http::response(['is_accessible' => false, 'txt_to_verify' => 'x=y'])]);
        $this->postJson('/api/v1/bio-page/domain', ['domain' => 'links.example.com'])->assertUnprocessable();

        // Losing the plan pauses the domain; disconnecting removes it from the hosting account.
        Sanctum::actingAs($owner, ['*']);
        \App\Models\Subscription::where('user_id', $owner->id)->delete();
        Cache::flush();
        $this->getJson('/api/v1/public/bio-domains/links.example.com')->assertNotFound();
        $this->deleteJson('/api/v1/bio-page/domain')->assertOk()->assertJsonPath('data.domain', null);
        $this->assertSame([], $parked);
        $this->assertSame(0, DB::table('bio_domains')->count());

        // The token is write-only in the admin settings.
        Sanctum::actingAs(User::factory()->create(['email_verified_at' => now(), 'role' => 'superadmin']), ['*']);
        $settings = $this->putJson('/api/v1/management/settings/hosting', ['version' => 1, 'enabled' => true, 'api_token' => '', 'username' => 'u1', 'website' => '247.bd', 'dns_target' => '203.0.113.10'])->assertOk();
        $settings->assertJsonPath('data.hosting.values.api_token_configured', true)->assertJsonMissingPath('data.hosting.values.api_token');
        $this->assertStringNotContainsString('secret-token', $settings->getContent());
        $this->assertStringNotContainsString('secret-token', (string) DB::table('platform_settings')->where('section', 'hosting')->value('payload'));
    }
}

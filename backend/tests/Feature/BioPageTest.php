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
}

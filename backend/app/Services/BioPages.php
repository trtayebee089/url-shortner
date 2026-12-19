<?php

namespace App\Services;

use App\Models\BioPage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class BioPages
{
    public function enabled(): void
    {
        abort_unless(config('bio.enabled'), 503, 'Bio pages are temporarily unavailable.');
    }

    public function published(string $username): BioPage
    {
        $this->enabled();
        // Always check authoritative publication/account state before reading a cached revision.
        $page = BioPage::with('user')->where('normalized_username', strtolower($username))->firstOrFail();
        abort_unless($page->user?->status === 'active' && $page->user?->hasVerifiedEmail(), 404);
        abort_if($page->status === 'suspended' || $page->suspended_at, 410, 'This page is suspended.');
        abort_unless($page->status === 'published' && $page->published_revision_id, 404, 'This page is not published.');
        $page->load('revision');
        abort_unless($page->revision && $page->revision->bio_page_id === $page->id && $page->revision->schema_version === 1, 503, 'Page unavailable.');

        return $page;
    }

    public function payload(BioPage $page): array
    {
        $build = function () use ($page) {
            $document = $page->revision->document;
            $document['blocks'] = array_values(array_filter($document['blocks'], fn ($b) => $b['visible']));
            $document['profile']['socials'] = array_values(array_filter($document['profile']['socials'], fn ($s) => $s['visible']));

            return ['username' => $page->username, 'revision' => $page->revision->revision_number, 'document' => $document, 'url' => $this->url($page)];
        };
        try {
            $payload = Cache::remember('bio:'.$page->id.':'.$page->published_revision_id, max(1, min(300, config('bio.cache_ttl'))), $build);
        } catch (Throwable $e) {
            report($e);

            $payload = $build();
        }

        // Tracking entitlements and IDs must reflect downgrades immediately, outside the page cache.
        // Sign-up forms disappear at once if the owner's plan stops including them.
        if (! app(BillingService::class)->allows($page->user, 'email_collection')) {
            $payload['document']['blocks'] = array_values(array_filter($payload['document']['blocks'], fn ($block) => $block['type'] !== 'email'));
        }

        return [...$payload, 'tracking' => app(AdvertisingTracking::class)->customerPublic($page->user), 'branding' => ! app(BillingService::class)->allows($page->user, 'remove_branding')];
    }

    public function invalidate(BioPage $page): void
    {
        try {
            Cache::forget('bio:'.$page->id.':'.$page->published_revision_id);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function url(BioPage $page): string
    {
        return rtrim(config('shortener.frontend_url'), '/').'/@'.$page->username;
    }

    public function keys(BioPage $page, array $document): void
    {
        $ids = array_merge(array_column($document['blocks'], 'id'), array_column($document['profile']['socials'], 'id'));
        $query = DB::table('bio_block_keys')->where('bio_page_id', $page->id);
        if ((clone $query)->whereIn('block_key', $ids)->where('retired', true)->exists()) {
            throw ValidationException::withMessages(['document' => 'A deleted block ID cannot be reused. Add a new block instead.']);
        }
        (clone $query)->whereNotIn('block_key', $ids)->update(['retired' => true]);
        foreach ($ids as $id) {
            DB::table('bio_block_keys')->insertOrIgnore(['bio_page_id' => $page->id, 'block_key' => $id, 'retired' => false]);
        }
    }
}

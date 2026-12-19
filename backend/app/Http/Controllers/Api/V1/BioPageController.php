<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BioPage;
use App\Models\BioPageRevision;
use App\Services\BioAnalytics;
use App\Services\BioDocument;
use App\Services\BioPages;
use App\Services\QrCodeService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BioPageController extends Controller
{
    public function __construct(private BioPages $pages, private BioDocument $documents) {}

    private function owner(Request $request): BioPage
    {
        $this->pages->enabled();
        $page = BioPage::where('user_id', $request->user()->id)->firstOrFail();
        $this->authorize('update', $page);

        return $page;
    }

    private function payload(BioPage $p): array
    {
        return ['username' => $p->username, 'draft_document' => $p->draft_document, 'draft_version' => $p->draft_version, 'status' => $p->status, 'has_published_revision' => (bool) $p->published_revision_id, 'url' => $this->pages->url($p), 'branding' => ! app(\App\Services\BillingService::class)->allows($p->user, 'remove_branding'), 'email_collection' => app(\App\Services\BillingService::class)->allows($p->user, 'email_collection')];
    }

    public function show(Request $r)
    {
        $this->pages->enabled();
        $p = BioPage::where('user_id', $r->user()->id)->first();

        return response()->json(['data' => $p ? $this->payload($this->owner($r)) : null]);
    }

    public function availability(string $username)
    {
        $this->pages->enabled();
        $name = $this->documents->username($username);

        return response()->json(['data' => ['username' => $name, 'available' => ! BioPage::where('normalized_username', $name)->exists()]]);
    }

    public function store(Request $r)
    {
        $this->pages->enabled();
        $data = $r->validate(['username' => ['required', 'string', 'max:30']]);
        $name = $this->documents->username($data['username']);
        try {
            $p = BioPage::create(['user_id' => $r->user()->id, 'username' => $name, 'draft_document' => $this->documents->empty()]);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'This username is taken or your account already has a page.');
        }

        return response()->json(['data' => $this->payload($p->refresh()), 'message' => 'Username claimed.'], 201);
    }

    public function update(Request $r)
    {
        $p = $this->owner($r);
        $input = $r->validate(['draft_version' => ['required', 'integer'], 'document' => ['required', 'array']]);
        $document = $this->documents->validate($input['document']);
        $p = DB::transaction(function () use ($p, $input, $document) {
            $p = BioPage::lockForUpdate()->findOrFail($p->id);
            abort_unless($p->draft_version === $input['draft_version'], 409, 'A newer draft exists. Reload before editing again.');
            // Avatar paths can only be changed through the upload/removal endpoints.
            abort_unless(($document['profile']['avatar'] ?? null) === ($p->draft_document['profile']['avatar'] ?? null), 422, 'Upload avatars using the avatar endpoint.');
            $this->pages->keys($p, $document);
            $p->update(['draft_document' => $document, 'draft_version' => $p->draft_version + 1]);

            return $p;
        });

        return response()->json(['data' => $this->payload($p), 'message' => 'Draft saved.']);
    }

    public function publish(Request $r)
    {
        $p = $this->owner($r);
        $input = $r->validate(['draft_version' => ['required', 'integer']]);
        $p = DB::transaction(function () use ($p, $input) {
            $p = BioPage::lockForUpdate()->findOrFail($p->id);
            abort_if($p->suspended_at || $p->status === 'suspended', 403, 'This page is suspended.');
            abort_unless($p->draft_version === $input['draft_version'], 409, 'A newer draft exists. Reload before publishing.');
            $doc = $this->documents->validate($p->draft_document);
            abort_unless(trim($doc['profile']['name']) !== '' && count($this->documents->actions($doc)) > 0, 422, 'Add a display name and at least one visible link.');
            $revision = BioPageRevision::firstOrCreate(['bio_page_id' => $p->id, 'draft_version' => $p->draft_version], ['revision_number' => (int) BioPageRevision::where('bio_page_id', $p->id)->max('revision_number') + 1, 'document' => $doc, 'schema_version' => 1, 'published_at' => now()]);
            $this->pages->invalidate($p);
            $p->update(['published_revision_id' => $revision->id, 'status' => 'published']);

            return $p;
        });
        $this->pages->invalidate($p);

        return response()->json(['data' => $this->payload($p), 'message' => 'Your page is live!']);
    }

    public function unpublish(Request $r)
    {
        $p = $this->owner($r);
        DB::transaction(function () use ($p) {
            $locked = BioPage::lockForUpdate()->findOrFail($p->id);
            abort_if($locked->suspended_at, 403, 'This page is suspended.');
            $locked->update(['status' => 'unpublished']);
        });
        $this->pages->invalidate($p);

        return response()->json(['data' => $this->payload($p->refresh()), 'message' => 'Page unpublished.']);
    }

    public function qr(Request $r, QrCodeService $qr)
    {
        $p = $this->owner($r);

        return response($qr->svg($this->pages->url($p)), 200, ['Content-Type' => 'image/svg+xml', 'Content-Disposition' => 'attachment; filename="bio-'.$p->username.'.svg"']);
    }

    public function analytics(Request $r, BioAnalytics $analytics)
    {
        $r->validate(['days' => ['sometimes', 'integer', 'in:7,30']]);

        return response()->json(['data' => $analytics->summary($this->owner($r), (int) $r->input('days', 7))]);
    }
}

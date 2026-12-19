<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BioPage;
use App\Services\BillingService;
use App\Services\BioPages;
use App\Services\SubscriberWebhook;
use App\Services\TableExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BioSubscriberController extends Controller
{
    private const LIMIT = 50000;

    public function __construct(private BioPages $pages, private BillingService $billing) {}

    /** Public sign-up from a published page's email block. The answer never reveals whether an address was already on the list. */
    public function store(Request $request, string $username)
    {
        $page = $this->pages->published($username);
        abort_unless($this->billing->allows($page->user, 'email_collection') && collect($page->revision->document['blocks'])->contains(fn ($block) => $block['type'] === 'email' && $block['visible']), 404);
        $data = $request->validate(['email' => ['required', 'string', 'email:rfc', 'max:191'], 'website' => ['nullable', 'string', 'max:200']]);
        $done = response()->json(['data' => null, 'message' => 'Thanks for subscribing.'], 201)->header('Cache-Control', 'no-store');
        // Bots fill the hidden field; people never see it.
        if (filled($data['website'] ?? null) || DB::table('bio_subscribers')->where('bio_page_id', $page->id)->count() >= self::LIMIT) {
            return $done;
        }
        $email = strtolower($data['email']);
        $added = DB::table('bio_subscribers')->insertOrIgnore(['bio_page_id' => $page->id, 'email' => $email, 'subscribed_at' => now()]);
        if ($added && $page->subscriber_webhook_url) {
            $url = $page->subscriber_webhook_url;
            $payload = ['event' => 'subscriber.created', 'email' => $email, 'page' => $page->username, 'subscribed_at' => now()->toIso8601String()];
            dispatch(fn () => app(SubscriberWebhook::class)->send($url, $payload))->afterResponse();
        }

        return $done;
    }

    public function index(Request $request)
    {
        $page = $this->owned($request);
        $allowed = $this->billing->allows($request->user(), 'email_collection');

        return response()->json(['data' => $page ? DB::table('bio_subscribers')->where('bio_page_id', $page->id)->orderByDesc('id')->paginate(50, ['id', 'email', 'subscribed_at']) : null,
            'meta' => ['allowed' => $allowed, 'has_page' => (bool) $page, 'webhook_url' => $page?->subscriber_webhook_url]]);
    }

    public function export(Request $request)
    {
        $data = $request->validate(['format' => 'required|in:csv,xlsx']);
        $page = $this->owned($request) ?? abort(404);
        $rows = (function () use ($page) {
            foreach (DB::table('bio_subscribers')->where('bio_page_id', $page->id)->orderBy('id')->lazy(1000) as $row) {
                yield [$row->email, substr((string) $row->subscribed_at, 0, 16)];
            }
        })();
        $xlsx = $data['format'] === 'xlsx';

        return response($xlsx ? TableExport::xlsx('Subscribers', ['Email', 'Subscribed (UTC)'], $rows) : TableExport::csv(['Email', 'Subscribed (UTC)'], $rows), 200, [
            'Content-Type' => $xlsx ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="subscribers-'.$page->username.'-'.now()->toDateString().'.'.$data['format'].'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(Request $request, int $subscriber)
    {
        $page = $this->owned($request) ?? abort(404);
        abort_unless(DB::table('bio_subscribers')->where('bio_page_id', $page->id)->where('id', $subscriber)->delete(), 404);

        return response()->json(['data' => null, 'message' => 'Subscriber removed.']);
    }

    public function webhook(Request $request, SubscriberWebhook $webhook)
    {
        abort_unless($this->billing->allows($request->user(), 'email_collection'), 403, 'Email collection is not included in your plan.');
        $data = $request->validate(['webhook_url' => ['present', 'nullable', 'string', 'max:2048']]);
        $page = $this->owned($request) ?? abort(404);
        if (filled($data['webhook_url'])) {
            $webhook->check($data['webhook_url']);
        }
        $page->forceFill(['subscriber_webhook_url' => $data['webhook_url'] ?: null])->save();

        return response()->json(['data' => ['webhook_url' => $page->subscriber_webhook_url], 'message' => filled($data['webhook_url']) ? 'Webhook saved.' : 'Webhook removed.']);
    }

    private function owned(Request $request): ?BioPage
    {
        $this->pages->enabled();

        return BioPage::where('user_id', $request->user()->id)->first();
    }
}

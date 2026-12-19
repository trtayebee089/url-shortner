<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BioPage;
use App\Services\BillingService;
use App\Services\BioPages;
use App\Services\HostingDomains;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class BioDomainController extends Controller
{
    public function __construct(private BioPages $pages, private BillingService $billing, private HostingDomains $hosting) {}

    /** Which page a custom domain shows. Used by the website for every request that arrives on a host other than its own. */
    public function resolve(string $host)
    {
        $host = strtolower($host);
        $username = Cache::remember('bio-domain:'.$host, 60, function () use ($host) {
            $row = DB::table('bio_domains')->join('bio_pages', 'bio_pages.id', '=', 'bio_domains.bio_page_id')->where('bio_domains.domain', $host)->where('bio_domains.status', 'active')->first(['bio_pages.id', 'bio_pages.username']);
            $page = $row ? BioPage::with('user')->find($row->id) : null;

            // The domain stops working as soon as the owner's plan no longer includes it.
            return $page && $page->user && $this->billing->allows($page->user, 'custom_domain') ? $page->username : '';
        });
        abort_if($username === '', 404);

        return response()->json(['data' => ['username' => $username]])->header('Cache-Control', 'no-store');
    }

    public function show(Request $request)
    {
        return response()->json(['data' => $this->payload($request)]);
    }

    public function store(Request $request)
    {
        $this->allowed($request);
        $page = $this->page($request) ?? abort(422, 'Create your page before connecting a domain.');
        $data = $request->validate(['domain' => ['required', 'string', 'max:191']]);
        $domain = strtolower(trim(preg_replace('~^https?://~i', '', $data['domain']), " /."));
        $domain = preg_replace('/^www\./', '', $domain);
        $own = strtolower((string) parse_url(config('shortener.frontend_url'), PHP_URL_HOST));
        $site = strtolower($this->hosting->config()['website']);
        if (! preg_match('/^(?=.{4,191}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/', $domain)) {
            throw ValidationException::withMessages(['domain' => 'Enter a domain such as example.com or links.example.com.']);
        }
        foreach (array_filter([$own, $site]) as $reserved) {
            if ($domain === $reserved || str_ends_with($domain, '.'.$reserved)) {
                throw ValidationException::withMessages(['domain' => 'This domain cannot be used.']);
            }
        }
        abort_if(DB::table('bio_domains')->where('bio_page_id', $page->id)->exists(), 409, 'Remove your current domain before adding another.');
        try {
            $check = $this->hosting->verify($domain);
        } catch (Throwable $exception) {
            throw ValidationException::withMessages(['domain' => 'This domain could not be checked: '.$exception->getMessage()]);
        }
        try {
            DB::table('bio_domains')->insert(['bio_page_id' => $page->id, 'domain' => $domain, 'status' => 'pending', 'txt_record' => $check['txt'], 'created_at' => now(), 'updated_at' => now()]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['domain' => 'This domain is already connected to another page.']);
        }
        $this->billing->audit($request->user(), 'bio_domain.added', 'bio_page', $page->id, ['domain' => $domain]);

        return response()->json(['data' => $this->payload($request), 'message' => 'Domain added. Set the DNS records below, then check the connection.'], 201);
    }

    /** Asks the hosting provider whether the DNS is in place and, once it is, attaches the domain to the site. */
    public function check(Request $request)
    {
        $this->allowed($request);
        $page = $this->page($request) ?? abort(404);
        $row = DB::table('bio_domains')->where('bio_page_id', $page->id)->first() ?? abort(404);
        $lock = Cache::lock('bio-domain-check:'.$row->id, 60);
        abort_unless($lock->get(), 409, 'A check is already running.');
        try {
            $check = $this->hosting->verify($row->domain);
            if (! $check['accessible']) {
                DB::table('bio_domains')->where('id', $row->id)->update(['txt_record' => $check['txt'] ?? $row->txt_record, 'last_error' => 'The DNS records are not visible yet. Changes can take up to an hour to spread.', 'updated_at' => now()]);

                return response()->json(['data' => $this->payload($request), 'message' => 'Not connected yet. Check the DNS records and try again in a few minutes.']);
            }
            $this->hosting->attach($row->domain);
            DB::table('bio_domains')->where('id', $row->id)->update(['status' => 'active', 'last_error' => null, 'activated_at' => now(), 'updated_at' => now()]);
            Cache::forget('bio-domain:'.$row->domain);
            Cache::forget('bio-domain-origins');
            $this->billing->audit($request->user(), 'bio_domain.activated', 'bio_page', $page->id, ['domain' => $row->domain]);

            return response()->json(['data' => $this->payload($request), 'message' => 'Your domain is connected. Secure browsing (HTTPS) can take a little while to start.']);
        } catch (Throwable $exception) {
            DB::table('bio_domains')->where('id', $row->id)->update(['last_error' => mb_substr($exception->getMessage(), 0, 500), 'updated_at' => now()]);

            return response()->json(['data' => $this->payload($request), 'message' => 'The domain could not be connected.'], 422);
        } finally {
            $lock->release();
        }
    }

    public function destroy(Request $request)
    {
        $page = $this->page($request) ?? abort(404);
        $row = DB::table('bio_domains')->where('bio_page_id', $page->id)->first() ?? abort(404);
        if ($row->status === 'active' && $this->hosting->enabled()) {
            try {
                $this->hosting->detach($row->domain);
            } catch (Throwable $exception) {
                abort(502, 'The domain could not be disconnected: '.$exception->getMessage());
            }
        }
        DB::table('bio_domains')->where('id', $row->id)->delete();
        Cache::forget('bio-domain:'.$row->domain);
        Cache::forget('bio-domain-origins');
        $this->billing->audit($request->user(), 'bio_domain.removed', 'bio_page', $page->id, ['domain' => $row->domain]);

        return response()->json(['data' => $this->payload($request), 'message' => 'Domain removed.']);
    }

    private function allowed(Request $request): void
    {
        abort_unless($this->billing->allows($request->user(), 'custom_domain'), 403, 'Custom domains are not included in your plan.');
        abort_unless($this->hosting->enabled(), 503, 'Custom domains are not available yet.');
    }

    private function page(Request $request): ?BioPage
    {
        $this->pages->enabled();

        return BioPage::where('user_id', $request->user()->id)->first();
    }

    private function payload(Request $request): array
    {
        $page = $this->page($request);
        $row = $page ? DB::table('bio_domains')->where('bio_page_id', $page->id)->first() : null;
        $target = $this->hosting->config()['dns_target'];

        return [
            'allowed' => $this->billing->allows($request->user(), 'custom_domain'), 'available' => $this->hosting->enabled(), 'has_page' => (bool) $page, 'username' => $page?->username,
            'domain' => $row ? ['name' => $row->domain, 'status' => $row->status, 'txt_record' => $row->txt_record, 'last_error' => $row->last_error, 'activated_at' => $row->activated_at] : null,
            // An address is used with an A record; a host name with a CNAME record.
            'dns' => ['target' => $target, 'type' => filter_var($target, FILTER_VALIDATE_IP) ? 'A' : 'CNAME'],
        ];
    }
}

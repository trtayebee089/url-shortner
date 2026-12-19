<?php

namespace App\Services;

use App\Jobs\RecordBioEvent;
use App\Models\BioPage;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class BioAnalytics
{
    public function record(BioPage $page, Request $request, string $type, ?string $block = null): void
    {
        if ($request->isMethod('HEAD') || preg_match('/bot|crawler|spider|preview|facebookexternalhit/i', $request->userAgent() ?? '')) {
            return;
        }
        // Do not queue identifiers at all until a dedicated key is configured.
        if (strlen((string) config('bio.hash_key')) < 32) {
            logger()->warning('Bio analytics requires BIO_ANALYTICS_HASH_KEY (at least 32 characters).');

            return;
        }
        $now = CarbonImmutable::now('UTC');
        $date = $now->setTimezone('Asia/Dhaka')->toDateString();
        $hash = hash_hmac('sha256', ($request->ip() ?? '').'|'.($request->userAgent() ?? '').'|'.$date, config('bio.hash_key'));
        try {
            if ($type === 'view' && ! Cache::add('bio:view:'.$page->id.':'.$hash, true, 10)) {
                return;
            }
            $agent = $request->userAgent() ?? '';
            RecordBioEvent::dispatch([
                'event_id' => (string) Str::uuid(), 'bio_page_id' => $page->id,
                'revision_id' => $page->published_revision_id, 'block_key' => $block,
                'event_type' => $type, 'occurred_at' => $now->toDateTimeString(), 'stat_date' => $date,
                'visitor_hash' => $hash,
                'referrer_host' => Str::limit(strtolower((string) parse_url($request->header('referer', ''), PHP_URL_HOST)), 253, '') ?: null,
                'device' => preg_match('/ipad|tablet/i', $agent) ? 'tablet' : (preg_match('/mobile|android|iphone/i', $agent) ? 'mobile' : 'desktop'),
                'country' => config('shortener.trust_geo_headers') && preg_match('/^[A-Z]{2}$/', $request->header('CF-IPCountry', '')) ? $request->header('CF-IPCountry') : null,
            ])->onQueue('analytics');
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function summary(BioPage $page, int $days): array
    {
        $to = CarbonImmutable::now('Asia/Dhaka')->startOfDay();
        $from = $to->subDays($days - 1);
        $range = [$from->toDateString(), $to->toDateString()];
        $daily = DB::table('bio_page_daily_stats')->where('bio_page_id', $page->id)->whereBetween('stat_date', $range)->orderBy('stat_date')->get();
        $visitors = DB::table('bio_page_daily_visitors')->where('bio_page_id', $page->id)->whereBetween('stat_date', $range)->where('viewed', true);
        $unique = (clone $visitors)->count();
        $engaged = (clone $visitors)->where('clicked', true)->count();
        $events = DB::table('bio_page_events')->where('bio_page_id', $page->id)->whereBetween('stat_date', $range);
        $breakdown = fn ($column) => (clone $events)->where('event_type', 'view')->select($column)->selectRaw('COUNT(*) as count')->groupBy($column)->orderByDesc('count')->limit(20)->get();
        $actions = app(BioDocument::class)->actions($page->draft_document);
        if ($page->revision) {
            $actions = app(BioDocument::class)->actions($page->revision->document) + $actions;
        }
        $top = DB::table('bio_block_daily_stats')->where('bio_page_id', $page->id)->whereBetween('stat_date', $range)->select('block_key')->selectRaw('SUM(clicks) as clicks')->groupBy('block_key')->orderByDesc('clicks')->limit(20)->get()->map(fn ($b) => ['id' => $b->block_key, 'title' => $actions[$b->block_key]['title'] ?? 'Removed link', 'clicks' => (int) $b->clicks]);
        $series = [];
        for ($d = $from; $d <= $to; $d = $d->addDay()) {
            $row = $daily->firstWhere('stat_date', $d->toDateString());
            $series[] = ['date' => $d->toDateString(), 'views' => (int) ($row->views ?? 0), 'clicks' => (int) ($row->clicks ?? 0)];
        }

        return ['views' => (int) $daily->sum('views'), 'clicks' => (int) $daily->sum('clicks'), 'visitor_days' => $unique, 'engagement_rate' => $unique ? round(100 * $engaged / $unique, 1) : 0, 'daily' => $series, 'top_links' => $top, 'referrers' => $breakdown('referrer_host'), 'devices' => $breakdown('device'), 'countries' => config('shortener.trust_geo_headers') ? $breakdown('country') : null, 'last_updated' => $daily->max('updated_at'), 'timezone' => 'Asia/Dhaka', 'configured' => strlen((string) config('bio.hash_key')) >= 32];
    }
}

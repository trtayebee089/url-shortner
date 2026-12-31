<?php

namespace App\Services\FollowUps\Rules;

use App\Models\BioPage;
use App\Services\FollowUps\Due;
use App\Services\FollowUps\FollowUpRule;
use App\Services\FollowUps\Links;
use App\Services\FollowUps\Owners;
use App\Services\FollowUps\Steps;
use App\Services\FollowUps\Timing;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Published a page a week ago and it has never been opened: one nudge to share it. */
class PageQuiet implements FollowUpRule
{
    public function due(CarbonInterface $now): iterable
    {
        if (! config('bio.enabled')) {
            return;
        }
        $day = Timing::day('page_quiet');
        // No false alarms: if no page at all was counted lately, the fault may be our own counting.
        if (! DB::table('bio_page_daily_stats')->where('views', '>', 0)->where('stat_date', '>=', $now->copy()->subDays($day + 2)->toDateString())->exists()) {
            return;
        }
        $first = DB::table('bio_page_revisions')->selectRaw('bio_page_id, min(published_at) as first_published_at')->groupBy('bio_page_id');
        $pages = BioPage::query()->joinSub($first, 'first_revision', 'first_revision.bio_page_id', '=', 'bio_pages.id')
            ->where('status', 'published')->whereNotNull('published_revision_id')->whereNull('suspended_at')
            ->where('first_revision.first_published_at', '>', $now->copy()->subDays($day + 3))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('bio_page_daily_stats')->whereColumn('bio_page_daily_stats.bio_page_id', 'bio_pages.id')->where('views', '>', 0))
            ->select('bio_pages.*', 'first_revision.first_published_at')->with('user');
        foreach ($pages->lazyById(200, 'bio_pages.id', 'id') as $page) {
            if (! Owners::includes($page->user) || ! $page->user->hasVerifiedEmail()) {
                continue;
            }
            if (Steps::within(Carbon::parse($page->first_published_at)->addDays($day), $now)) {
                yield new Due($page->user, 'page_quiet', params: ['page' => $page->username, 'page_url' => preg_replace('#^https?://#', '', Links::app('/@'.$page->username)), 'days' => $day, 'url' => Links::app('/dashboard/share')]);
            }
        }
    }
}

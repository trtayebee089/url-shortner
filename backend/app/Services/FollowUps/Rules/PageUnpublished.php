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

/** Started a page and never published it. Counted from the page's creation. */
class PageUnpublished implements FollowUpRule
{
    private const KEYS = ['unpublished_1', 'unpublished_3'];

    public function due(CarbonInterface $now): iterable
    {
        if (! config('bio.enabled')) {
            return;
        }
        $days = Timing::days(...self::KEYS);
        $pages = BioPage::query()->where('status', 'draft')->whereNull('published_revision_id')->whereNull('suspended_at')
            ->where('created_at', '>', $now->copy()->subDays(max($days) + 3))->with('user');
        foreach ($pages->lazyById(200) as $page) {
            if (! Owners::includes($page->user) || ! $page->user->hasVerifiedEmail()) {
                continue;
            }
            $key = Steps::due($page->created_at, $days, $now);
            if ($key !== null) {
                yield new Due($page->user, $key, params: ['page' => $page->username, 'url' => Links::app('/dashboard/bio')]);
            }
        }
    }
}

<?php

namespace App\Services\FollowUps\Rules;

use App\Models\BioPage;
use App\Models\Link;
use App\Services\FollowUps\Due;
use App\Services\FollowUps\FollowUpRule;
use App\Services\FollowUps\Links;
use App\Services\FollowUps\Owners;
use App\Services\FollowUps\Steps;
use App\Services\FollowUps\Timing;
use Carbon\CarbonInterface;

/** Confirmed their email and has no page and no link yet. Counted from the moment they became able to create one. */
class NothingCreated implements FollowUpRule
{
    private const KEYS = ['no_page_1', 'no_page_4'];

    public function due(CarbonInterface $now): iterable
    {
        $days = Timing::days(...self::KEYS);
        $bound = $now->copy()->subDays(max($days) + 3);
        $users = Owners::query()->whereNotNull('email_verified_at')
            ->where(fn ($query) => $query->where('created_at', '>', $bound)->orWhere('email_verified_at', '>', $bound))
            ->whereNotIn('id', BioPage::query()->select('user_id'))
            ->whereNotIn('id', Link::query()->select('user_id')->whereNotNull('user_id'));
        foreach ($users->lazyById(200) as $user) {
            $since = $user->email_verified_at->gt($user->created_at) ? $user->email_verified_at : $user->created_at;
            $key = Steps::due($since, $days, $now);
            if ($key !== null) {
                yield new Due($user, $key, params: ['url' => Links::app(config('bio.enabled') ? '/dashboard/bio' : '/dashboard')]);
            }
        }
    }
}

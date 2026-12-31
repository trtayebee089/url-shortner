<?php

namespace App\Services\FollowUps\Rules;

use App\Services\FollowUps\Due;
use App\Services\FollowUps\FollowUpRule;
use App\Services\FollowUps\Links;
use App\Services\FollowUps\Owners;
use App\Services\FollowUps\Steps;
use App\Services\FollowUps\Timing;
use Carbon\CarbonInterface;

/** Signed up with an email address and never confirmed it. Counted from sign-up. */
class EmailUnverified implements FollowUpRule
{
    private const KEYS = ['unverified_1', 'unverified_3', 'unverified_7'];

    public function due(CarbonInterface $now): iterable
    {
        $days = Timing::days(...self::KEYS);
        $users = Owners::query()->whereNull('email_verified_at')->where('created_at', '>', $now->copy()->subDays(max($days) + 3));
        foreach ($users->lazyById(200) as $user) {
            $key = Steps::due($user->created_at, $days, $now);
            if ($key !== null) {
                // The button confirms the address itself, with a link that lasts longer than the first email's.
                yield new Due($user, $key, params: ['url' => Links::verification($user)]);
            }
        }
    }
}

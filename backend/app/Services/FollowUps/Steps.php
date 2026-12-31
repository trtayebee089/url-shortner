<?php

namespace App\Services\FollowUps;

use Carbon\CarbonInterface;

final class Steps
{
    /** A message is due from its moment for this long and then never, so switching on or an outage mails no backlog. */
    public const WINDOW_HOURS = 48;

    /**
     * Which reminder of a series is due: the latest one whose moment has come within the window.
     *
     * @param  array<string, int>  $days  message key => days after $since
     */
    public static function due(CarbonInterface $since, array $days, CarbonInterface $now): ?string
    {
        arsort($days);
        foreach ($days as $key => $day) {
            if (self::within($since->copy()->addDays($day), $now)) {
                return $key;
            }
        }

        return null;
    }

    public static function within(CarbonInterface $moment, CarbonInterface $now): bool
    {
        return $moment->lte($now) && $now->lt($moment->copy()->addHours(self::WINDOW_HOURS));
    }
}

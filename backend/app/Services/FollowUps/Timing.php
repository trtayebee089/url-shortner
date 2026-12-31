<?php

namespace App\Services\FollowUps;

use App\Services\PlatformSettings;

/** The one place rules read their timings from. */
final class Timing
{
    /** Default day of each timed reminder, by message key. The setting is named after the key, not the day. */
    public const DAYS = [
        'unverified_1' => 1, 'unverified_3' => 3, 'unverified_7' => 7,
        'no_page_1' => 1, 'no_page_4' => 4,
        'unpublished_1' => 1, 'unpublished_3' => 3,
        'page_quiet' => 7,
        'checkout_abandoned_3' => 3,
        'payment_incomplete_3' => 3,
    ];

    /** Reminders that must stay in this order: a later one cannot be set before an earlier one. */
    public const SERIES = [['unverified_1', 'unverified_3', 'unverified_7'], ['no_page_1', 'no_page_4'], ['unpublished_1', 'unpublished_3']];

    /** @return array<string, int> */
    public static function days(string ...$keys): array
    {
        $saved = app(PlatformSettings::class)->values('followups');
        $days = [];
        foreach ($keys as $key) {
            $days[$key] = (int) ($saved['day_'.$key] ?? self::DAYS[$key]);
        }

        return $days;
    }

    public static function day(string $key): int
    {
        return self::days($key)[$key];
    }
}

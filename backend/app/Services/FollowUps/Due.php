<?php

namespace App\Services\FollowUps;

use App\Models\User;

/** One message one person qualifies for at this moment. */
final class Due
{
    /**
     * @param  string  $scope  What the message is about ('' = the account). Decides what "once" means.
     * @param  array<string, string|int>  $params  Placeholder values; "url" is the button's link.
     */
    public function __construct(
        public readonly User $user,
        public readonly string $key,
        public readonly string $scope = '',
        public readonly array $params = [],
    ) {}
}

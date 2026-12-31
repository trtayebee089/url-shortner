<?php

namespace App\Services\FollowUps;

use Carbon\CarbonInterface;

/** Answers one question: who qualifies for this message right now. Never sends, never reads the send log or consent. */
interface FollowUpRule
{
    /** @return iterable<Due> */
    public function due(CarbonInterface $now): iterable;
}

<?php

namespace App\Policies;

use App\Models\BioPage;
use App\Models\User;

class BioPagePolicy
{
    public function update(User $user, BioPage $page): bool
    {
        return $page->user_id === $user->id && $user->status === 'active' && $user->hasVerifiedEmail() && $user->tokenCan('account:manage');
    }
}

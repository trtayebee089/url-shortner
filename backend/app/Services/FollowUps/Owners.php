<?php

namespace App\Services\FollowUps;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Who a follow-up may be written to: active customers. Never staff, never disabled accounts. */
final class Owners
{
    public static function query(): Builder
    {
        return User::query()->where('role', 'user')->where('status', 'active');
    }

    public static function includes(?User $user): bool
    {
        return $user !== null && $user->role === 'user' && $user->status === 'active';
    }
}

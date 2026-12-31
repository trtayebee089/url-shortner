<?php

namespace App\Services\FollowUps;

use App\Models\User;
use Illuminate\Support\Facades\URL;

final class Links
{
    public static function app(string $path = '/dashboard'): string
    {
        return rtrim((string) config('shortener.frontend_url'), '/').$path;
    }

    /** A confirmation link that outlives a few days in a spam folder. */
    public static function verification(User $user): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addDays(3), ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())]);
    }
}

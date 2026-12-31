<?php

namespace App\Support;

use App\Models\User;

/** A token that grants one thing only: unsubscribing that user. It never expires; a link in an old email must still work. */
final class UnsubscribeToken
{
    public static function for(User $user): string
    {
        return self::encode((string) $user->getKey()).'.'.self::sign((string) $user->getKey());
    }

    public static function user(?string $token): ?User
    {
        $parts = explode('.', (string) $token);
        if (count($parts) !== 2) {
            return null;
        }
        $id = base64_decode(strtr($parts[0], '-_', '+/'), true);
        if ($id === false || ! ctype_digit($id) || ! hash_equals(self::sign($id), $parts[1])) {
            return null;
        }

        return User::find((int) $id);
    }

    private static function sign(string $id): string
    {
        return self::encode(hash_hmac('sha256', "unsubscribe|{$id}", (string) config('app.key'), true));
    }

    private static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}

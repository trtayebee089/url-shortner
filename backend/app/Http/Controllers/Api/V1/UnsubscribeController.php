<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\UnsubscribeToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UnsubscribeController extends Controller
{
    /** Shows the state. Changes nothing: mail scanners and link previews open every link. */
    public function show(Request $request): JsonResponse
    {
        return $this->state($this->user($request));
    }

    /** Also what a mail client's one-click button sends, so it works with no body. "subscribed": true turns reminders back on. */
    public function update(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $subscribe = $request->boolean('subscribed');
        if ($subscribe !== ($user->unsubscribed_at === null)) {
            $user->forceFill(['unsubscribed_at' => $subscribe ? null : now()])->save();
        }

        return $this->state($user);
    }

    private function user(Request $request): User
    {
        $user = UnsubscribeToken::user($request->query('t'));
        abort_unless($user !== null, 404);

        return $user;
    }

    private function state(User $user): JsonResponse
    {
        [$local, $domain] = explode('@', $user->email, 2) + [1 => ''];

        return response()->json(['data' => ['email' => mb_substr($local, 0, 1).'***@'.$domain, 'unsubscribed' => $user->unsubscribed_at !== null]])->header('Cache-Control', 'no-store');
    }
}

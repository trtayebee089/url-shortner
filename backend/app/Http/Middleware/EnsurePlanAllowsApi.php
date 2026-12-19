<?php

namespace App\Http\Middleware;

use App\Services\BillingService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/** Developer API tokens only work while the account's plan includes API access. Sign-in sessions are unaffected. */
class EnsurePlanAllowsApi
{
    public function __construct(private BillingService $billing) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->bearerToken() !== null) {
            $user = Auth::guard('sanctum')->user();
            $token = $user?->currentAccessToken();
            // Sign-in sessions hold every ability; developer tokens are scoped.
            if ($token instanceof PersonalAccessToken && ! in_array('*', $token->abilities ?? [], true)) {
                abort_unless($this->billing->allows($user, 'api_access'), 403, 'API access is not included in your plan. Upgrade to use API tokens.');
            }
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\BillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiTokenController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()->tokens()->select('id', 'name', 'last_used_at', 'expires_at', 'created_at')->latest()->get(), 'meta' => ['api_access' => app(BillingService::class)->allows($request->user(), 'api_access')]]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(app(BillingService::class)->allows($request->user(), 'api_access'), 403, 'API access is not included in your plan. Upgrade to create API tokens.');
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:365']]);
        $expiresAt = isset($data['expires_in_days']) ? now()->addDays($data['expires_in_days']) : now()->addDays(90);
        $token = $request->user()->createToken($data['name'], ['links:read', 'links:write', 'analytics:read'], $expiresAt);

        return response()->json(['data' => ['token' => $token->plainTextToken, 'expires_at' => $expiresAt->toIso8601String()], 'message' => 'Copy this token now. It will not be shown again.'], 201);
    }

    public function destroy(Request $request, int $token): JsonResponse
    {
        $deleted = $request->user()->tokens()->whereKey($token)->delete();
        abort_unless($deleted, 404);

        return response()->json(['data' => null, 'message' => 'API token revoked.']);
    }
}

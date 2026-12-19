<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\LinkResource;
use App\Models\Link;
use App\Services\AnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AnalyticsService $analytics): JsonResponse
    {
        $query = Link::whereBelongsTo($request->user());

        return response()->json(['data' => [
            'total_links' => (clone $query)->count(),
            'active_links' => (clone $query)->where('is_active', true)->where(fn ($item) => $item->whereNull('expires_at')->orWhere('expires_at', '>', now()))->count(),
            'total_clicks' => (int) (clone $query)->sum('clicks_count'),
            ...$analytics->forDashboard($request->user()),
            'recent_links' => LinkResource::collection((clone $query)->with('tags')->latest()->limit(5)->get()),
            'top_links' => LinkResource::collection((clone $query)->orderByDesc('clicks_count')->limit(5)->get()),
        ]]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\BioAnalytics;
use App\Services\BioDocument;
use App\Services\BioPages;
use Illuminate\Http\Request;

class BioPublicController extends Controller
{
    public function show(string $username, BioPages $pages)
    {
        return response()->json(['data' => $pages->payload($pages->published($username))])->header('Cache-Control', 'no-store');
    }

    public function view(Request $r, string $username, BioPages $pages, BioAnalytics $analytics)
    {
        $page = $pages->published($username);
        // Authenticated owners visiting their own public page are excluded too.
        if (auth('sanctum')->user()?->id !== $page->user_id) {
            $analytics->record($page, $r, 'view');
        }

        return response()->json(['data' => null], 202)->header('Cache-Control', 'no-store');
    }

    public function outbound(Request $r, string $username, string $blockKey, BioPages $pages, BioDocument $documents, BioAnalytics $analytics)
    {
        $page = $pages->published($username);
        $action = $documents->actions($page->revision->document)[$blockKey] ?? null;
        abort_unless($action, 404);
        $documents->safe($action['url']);
        $analytics->record($page, $r, 'click', $blockKey);

        return redirect()->away($action['url'], 302, ['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
    }
}

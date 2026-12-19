<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AbuseReport;
use App\Models\BioPage;
use App\Models\Link;
use App\Services\BioPages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class AbuseReportController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'short_code' => ['required_without:bio_username', 'prohibits:bio_username', 'nullable', 'string', 'max:64'],
            'bio_username' => ['required_without:short_code', 'prohibits:short_code', 'nullable', 'string', 'max:30'],
            'reporter_email' => ['nullable', 'email', 'max:255'],
            'reason' => ['required', Rule::in(['malware', 'phishing', 'spam', 'illegal', 'other'])],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);
        $link = isset($data['short_code']) ? Link::where('short_code', $data['short_code'])->first() : null;
        $page = isset($data['bio_username']) ? BioPage::where('normalized_username', strtolower($data['bio_username']))->firstOrFail() : null;
        if ($page) {
            app(BioPages::class)->enabled();
        }
        $fingerprint = hash_hmac('sha256', ($request->ip() ?? '').'|'.($page?->id ?? $data['short_code']).'|'.$data['reason'], (string) config('app.key'));
        if ($page && AbuseReport::where('report_fingerprint', $fingerprint)->where('created_at', '>', now()->subHour())->exists()) {
            return response()->json(['data' => null, 'message' => 'Report already received.'], 202);
        }
        unset($data['bio_username']);
        $report = AbuseReport::create([...$data, 'link_id' => $link?->id, 'bio_page_id' => $page?->id, 'report_fingerprint' => $fingerprint]);
        Log::notice('Abuse report submitted.', ['report_id' => $report->id, 'link_id' => $link?->id, 'reason' => $data['reason']]);

        return response()->json(['data' => null, 'message' => 'Report received for moderation.'], 201);
    }
}

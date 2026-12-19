<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CustomerTrackingSetting;
use App\Services\AdvertisingTracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerTrackingController extends Controller
{
    public function show(Request $request, AdvertisingTracking $tracking)
    {
        return response()->json(['data' => $tracking->customerConfig($request->user())])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, AdvertisingTracking $tracking)
    {
        $request->validate(['version' => ['required', 'integer', 'min:0']]);
        $data = AdvertisingTracking::validate($request->all(), false, $tracking->customerConfig($request->user())['limit']);
        DB::transaction(function () use ($request, $data) {
            DB::table('users')->where('id', $request->user()->id)->lockForUpdate()->first();
            $record = CustomerTrackingSetting::where('user_id', $request->user()->id)->lockForUpdate()->first();
            abort_unless(($record?->version ?? 0) === (int) $request->input('version'), 409, 'Tracking settings changed. Reload before saving.');
            CustomerTrackingSetting::updateOrCreate(['user_id' => $request->user()->id], ['payload' => $data, 'version' => ($record?->version ?? 0) + 1]);
        });

        return response()->json(['data' => $tracking->customerConfig($request->user()), 'message' => 'Tracking settings saved.'])->header('Cache-Control', 'private, no-store');
    }
}

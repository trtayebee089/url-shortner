<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\BioPage;
use App\Services\BioPages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BioModerationController extends Controller
{
    public function index()
    {
        return response()->json(['data' => BioPage::select('id', 'username', 'status', 'suspended_at', 'suspension_reason', 'updated_at')->latest()->paginate(25)]);
    }

    public function history(BioPage $bioPage)
    {
        return response()->json(['data' => AdminAuditLog::where('subject_type', 'bio_page')->where('subject_id', $bioPage->id)->latest()->paginate(25)]);
    }

    public function show(BioPage $bioPage)
    {
        return response()->json(['data' => ['username' => $bioPage->username, 'status' => $bioPage->status, 'document' => $bioPage->revision?->document]])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $r, BioPage $bioPage, BioPages $pages)
    {
        $input = $r->validate(['action' => ['required', 'in:suspend,restore'], 'reason' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($r, $bioPage, $input) {
            $p = BioPage::lockForUpdate()->findOrFail($bioPage->id);
            $suspend = $input['action'] === 'suspend';
            // Restore to unpublished: the owner must intentionally republish reviewed content.
            $p->update(['status' => $suspend ? 'suspended' : 'unpublished', 'suspended_at' => $suspend ? now() : null, 'suspension_reason' => $suspend ? $input['reason'] : null]);
            AdminAuditLog::create(['actor_id' => $r->user()->id, 'action' => 'bio.'.$input['action'], 'subject_type' => 'bio_page', 'subject_id' => $p->id, 'changes' => ['reason' => $input['reason']]]);
        });
        $pages->invalidate($bioPage);

        return response()->json(['data' => null, 'message' => 'Page '.$input['action'].' action recorded.']);
    }
}

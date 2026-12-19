<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** The developer API moves off the free plan. Paid plans keep whatever an administrator has set. */
    public function up(): void
    {
        $this->setApiAccess(false);
        // Stored labels still carry the old brand name.
        foreach (DB::table('plans')->get(['id', 'comparison_features']) as $plan) {
            $rows = json_decode($plan->comparison_features ?? 'null', true);
            if (! is_array($rows)) {
                continue;
            }
            foreach ($rows as &$row) {
                if (($row['key'] ?? null) === 'remove_branding') {
                    $row['label'] = 'Remove 247.bd branding';
                }
            }
            unset($row);
            DB::table('plans')->where('id', $plan->id)->update(['comparison_features' => json_encode($rows)]);
        }
    }

    public function down(): void
    {
        $this->setApiAccess(true);
    }

    private function setApiAccess(bool $included): void
    {
        foreach (DB::table('plans')->where('is_default', true)->get(['id', 'comparison_features']) as $plan) {
            $rows = json_decode($plan->comparison_features ?? 'null', true);
            if (! is_array($rows)) {
                continue;
            }
            foreach ($rows as &$row) {
                if (($row['key'] ?? null) === 'api_access') {
                    $row['included'] = $included;
                }
            }
            unset($row);
            DB::table('plans')->where('id', $plan->id)->update(['comparison_features' => json_encode($rows), 'updated_at' => now()]);
        }
    }
};

<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class RecordBioEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [5, 30, 120];

    public function __construct(public readonly array $event) {}

    public function handle(): void
    {
        if (! DB::table('bio_page_revisions')->where('id', $this->event['revision_id'])->where('bio_page_id', $this->event['bio_page_id'])->exists()) {
            return;
        }
        DB::transaction(function () {
            $e = $this->event;
            if (! DB::table('bio_page_events')->insertOrIgnore($e)) {
                return;
            }
            $key = ['bio_page_id' => $e['bio_page_id'], 'stat_date' => $e['stat_date']];
            // Serialize events for a page/day through the aggregate row on MySQL.
            DB::table('bio_page_daily_stats')->insertOrIgnore($key + ['views' => 0, 'clicks' => 0, 'updated_at' => now()]);
            DB::table('bio_page_daily_stats')->where($key)->lockForUpdate()->first();
            DB::table('bio_page_daily_stats')->where($key)->increment($e['event_type'] === 'view' ? 'views' : 'clicks', 1, ['updated_at' => now()]);
            $visitor = $key + ['visitor_hash' => $e['visitor_hash']];
            DB::table('bio_page_daily_visitors')->insertOrIgnore($visitor + ['viewed' => false, 'clicked' => false]);
            DB::table('bio_page_daily_visitors')->where($visitor)->update([$e['event_type'] === 'view' ? 'viewed' : 'clicked' => true]);
            if ($e['block_key']) {
                $block = $key + ['block_key' => $e['block_key']];
                DB::table('bio_block_daily_stats')->insertOrIgnore($block + ['clicks' => 0]);
                DB::table('bio_block_daily_stats')->where($block)->increment('clicks');
            }
        }, 3);
    }
}

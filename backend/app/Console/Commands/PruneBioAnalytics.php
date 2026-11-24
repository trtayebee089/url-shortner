<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneBioAnalytics extends Command
{
    protected $signature = 'bio:prune';

    protected $description = 'Prune raw bio events and visitor hashes; preserve daily and block aggregates';

    public function handle(): int
    {
        $days = max(30, (int) config('bio.retention_days'));
        DB::table('bio_page_events')->where('occurred_at', '<', now('UTC')->subDays($days))->delete();
        DB::table('bio_page_daily_visitors')->where('stat_date', '<', now('Asia/Dhaka')->subDays($days)->toDateString())->delete();
        $this->info('Bio analytics retention applied.');

        return self::SUCCESS;
    }
}

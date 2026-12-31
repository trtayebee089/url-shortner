<?php

namespace App\Console\Commands;

use App\Services\FollowUps\FollowUpRunner;
use App\Services\PlatformSettings;
use Illuminate\Console\Command;

class RunFollowUps extends Command
{
    protected $signature = 'followups:run {--dry-run : List who would be emailed without sending or logging anything}';

    protected $description = 'Send the follow-up emails that are due (unconfirmed email, unfinished setup, unfinished or failed payments)';

    public function handle(PlatformSettings $settings, FollowUpRunner $runner): int
    {
        // Console runs skip the API middleware that loads the saved SMTP and Stripe settings.
        $settings->applyRuntime();
        $values = $settings->values('followups');
        if (! $values['enabled'] && ! $this->option('dry-run')) {
            $this->info('Follow-ups are switched off. Use --dry-run to see who would be emailed.');

            return self::SUCCESS;
        }
        $report = $runner->run(dryRun: (bool) $this->option('dry-run'));
        if ($values['test_mode'] && ! $this->option('dry-run')) {
            $this->warn('Test mode: every email goes to '.($values['test_email'] ?: '(no test address saved)').'.');
        }
        $this->table(['Customer', 'Message', 'About', 'Outcome'], array_map(fn (array $row) => [$row['email'], $row['key'], $row['scope'], $row['outcome']], $report));
        $this->info(count($report).' decision(s).');

        return self::SUCCESS;
    }
}

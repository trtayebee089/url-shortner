<?php

namespace App\Services;

use App\Models\Link;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public const TIMEZONE = 'Asia/Dhaka';

    public function forUser(User $user, string $period): array
    {
        $summary = $this->summary($this->userClicks($user), $period);
        $summary['average_clicks_per_link'] = round($summary['total_clicks'] / max($user->links()->count(), 1), 1);

        return $summary;
    }

    public function forLink(Link $link, string $period): array
    {
        return $this->summary(DB::table('link_clicks')->where('link_id', $link->id), $period);
    }

    public function forDashboard(User $user): array
    {
        $today = CarbonImmutable::today(self::TIMEZONE);
        $visitorDays = min($this->retentionDays(), 90);
        $monthStart = $today->startOfMonth();
        $visitorStart = $today->subDays($visitorDays - 1);
        $clicks = $this->within($this->userClicks($user), min($monthStart, $visitorStart), $today->addDay());
        $counts = $clicks->selectRaw(
            'COUNT(CASE WHEN clicked_at >= ? AND visitor_key IS NULL THEN 1 END) AS unidentified_visits,
             COUNT(DISTINCT CASE WHEN clicked_at >= ? THEN visitor_key END) AS unique_visitors,
             COUNT(CASE WHEN clicked_at >= ? THEN 1 END) AS clicks_today,
             COUNT(CASE WHEN clicked_at >= ? THEN 1 END) AS clicks_this_month',
            [$visitorStart->utc(), $visitorStart->utc(), $today->utc(), $monthStart->utc()]
        )->first();

        return [
            'unique_visitors' => (int) $counts->unique_visitors,
            'unique_visitors_period_days' => $visitorDays,
            'unidentified_visits' => (int) $counts->unidentified_visits,
            'clicks_today' => (int) $counts->clicks_today,
            'clicks_this_month' => (int) $counts->clicks_this_month,
            'month_click_history_limited' => $this->retentionDays() < $today->day,
            'timezone' => self::TIMEZONE,
        ];
    }

    private function summary(Builder $scope, string $period): array
    {
        $days = match ($period) {
            '7d' => 7, '90d' => 90, default => 30
        };
        $today = CarbonImmutable::today(self::TIMEZONE);
        $from = $today->subDays($days - 1);
        $historyStart = $today->subDays($this->retentionDays() - 1);
        $clicks = $this->within($scope, max($from, $historyStart), $today->addDay());

        // Dhaka has had a fixed UTC+06:00 offset for the entire lifetime of the service.
        $reportDate = DB::getDriverName() === 'sqlite'
            ? "date(clicked_at, '+6 hours')"
            : 'DATE(DATE_ADD(clicked_at, INTERVAL 6 HOUR))';
        $series = (clone $clicks)->selectRaw("$reportDate AS report_date, COUNT(*) AS clicks, COUNT(DISTINCT visitor_key) AS unique_clicks")
            ->groupBy('report_date')->get()->keyBy('report_date');
        $timeline = collect(range(0, $days - 1))->map(function ($offset) use ($from, $series) {
            $date = $from->addDays($offset)->toDateString();
            $row = $series->get($date);

            return ['date' => $date, 'clicks' => (int) ($row->clicks ?? 0), 'unique_clicks' => (int) ($row->unique_clicks ?? 0)];
        });
        $visitorCounts = (clone $clicks)->selectRaw(
            'COUNT(DISTINCT visitor_key) AS unique_clicks, COUNT(*) - COUNT(visitor_key) AS unidentified_visits'
        )->first();

        return [
            'period' => $period,
            'timezone' => self::TIMEZONE,
            'click_history_limited' => $days > $this->retentionDays(),
            'total_clicks' => $timeline->sum('clicks'),
            'unique_clicks' => (int) $visitorCounts->unique_clicks,
            'unidentified_visits' => (int) $visitorCounts->unidentified_visits,
            'timeline' => $timeline,
            'referrers' => $this->dimension(clone $clicks, 'referrer_host', 'Direct'),
            'countries' => $this->dimension(clone $clicks, 'country_code', 'Unknown'),
            'devices' => $this->dimension(clone $clicks, 'device_type', 'Unknown', null),
            'browsers' => $this->dimension(clone $clicks, 'browser', 'Unknown'),
            'operating_systems' => $this->dimension(clone $clicks, 'operating_system', 'Unknown'),
        ];
    }

    private function retentionDays(): int
    {
        return max(1, (int) config('shortener.analytics_retention_days'));
    }

    private function userClicks(User $user): Builder
    {
        return DB::table('link_clicks')->join('links', 'links.id', '=', 'link_clicks.link_id')->where('links.user_id', $user->id);
    }

    private function within(Builder $query, CarbonImmutable $from, CarbonImmutable $until): Builder
    {
        return $query->where('clicked_at', '>=', $from->utc())->where('clicked_at', '<', $until->utc());
    }

    private function dimension(Builder $query, string $column, string $fallback, ?int $limit = 10): mixed
    {
        $result = $query->selectRaw("COALESCE(link_clicks.{$column}, ?) as label, COUNT(*) as value", [$fallback])
            ->groupBy("link_clicks.{$column}")->orderByDesc('value');

        return ($limit ? $result->limit($limit) : $result)->get();
    }
}

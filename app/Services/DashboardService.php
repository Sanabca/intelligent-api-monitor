<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\MonitoredEndpoint;
use App\Models\MonitoringResult;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    private const CACHE_TTL_SECONDS = 60;

    /**
     * @return array<string, mixed>
     */
    public function getSummary(User $user, string $range = '24h'): array
    {
        $cacheKey = self::cacheKey($user->id, $range);

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($user, $range): array {
            $since = $range === '7d' ? now()->subDays(7) : now()->subHours(24);
            $endpointIds = $user->monitoredEndpoints()->pluck('id');

            $endpointCounts = $this->getEndpointCounts($user);
            $activeIncidents = $endpointIds->isEmpty()
                ? 0
                : Incident::query()
                    ->whereIn('monitored_endpoint_id', $endpointIds)
                    ->active()
                    ->count();

            $metrics = $endpointIds->isEmpty()
                ? ['total_checks' => 0, 'uptime_percentage' => null, 'average_response_time_ms' => null]
                : $this->getAggregatedMetrics($endpointIds->all(), $since);

            $series = $endpointIds->isEmpty()
                ? []
                : $this->getResponseTimeSeries($endpointIds->all(), $since, $range);

            return [
                'range' => $range,
                'summary' => [
                    ...$endpointCounts,
                    'active_incidents' => $activeIncidents,
                    'total_checks' => $metrics['total_checks'],
                    'uptime_percentage' => $metrics['uptime_percentage'],
                    'average_response_time_ms' => $metrics['average_response_time_ms'],
                ],
                'response_time_series' => $series,
            ];
        });
    }

    public static function invalidateForUser(int $userId): void
    {
        Cache::forget(self::cacheKey($userId, '24h'));
        Cache::forget(self::cacheKey($userId, '7d'));
    }

    private static function cacheKey(int $userId, string $range): string
    {
        return "dashboard:user:{$userId}:{$range}";
    }

    /**
     * @return array<string, int>
     */
    private function getEndpointCounts(User $user): array
    {
        $row = $user->monitoredEndpoints()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN is_active = ? THEN 1 ELSE 0 END) as active', [true])
            ->selectRaw('SUM(CASE WHEN current_status = ? THEN 1 ELSE 0 END) as healthy', [MonitoredEndpoint::STATUS_HEALTHY])
            ->selectRaw('SUM(CASE WHEN current_status = ? THEN 1 ELSE 0 END) as degraded', [MonitoredEndpoint::STATUS_DEGRADED])
            ->selectRaw('SUM(CASE WHEN current_status = ? THEN 1 ELSE 0 END) as down', [MonitoredEndpoint::STATUS_DOWN])
            ->first();

        return [
            'total_endpoints' => (int) ($row->total ?? 0),
            'active_endpoints' => (int) ($row->active ?? 0),
            'healthy_endpoints' => (int) ($row->healthy ?? 0),
            'degraded_endpoints' => (int) ($row->degraded ?? 0),
            'down_endpoints' => (int) ($row->down ?? 0),
        ];
    }

    /**
     * @param  array<int, int>  $endpointIds
     * @return array{total_checks: int, uptime_percentage: float|null, average_response_time_ms: float|null}
     */
    private function getAggregatedMetrics(array $endpointIds, CarbonInterface $since): array
    {
        $isPgsql = DB::getDriverName() === 'pgsql';

        $upSelect = $isPgsql
            ? 'COUNT(*) FILTER (WHERE status IN (?, ?)) as up_checks'
            : 'SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as up_checks';

        $row = MonitoringResult::query()
            ->whereIn('monitored_endpoint_id', $endpointIds)
            ->where('checked_at', '>=', $since)
            ->selectRaw('COUNT(*) as total_checks')
            ->selectRaw($upSelect, [MonitoringResult::STATUS_HEALTHY, MonitoringResult::STATUS_DEGRADED])
            ->selectRaw('AVG(response_time_ms) as avg_response_time_ms')
            ->first();

        $totalChecks = (int) ($row->total_checks ?? 0);
        $upChecks = (int) ($row->up_checks ?? 0);

        return [
            'total_checks' => $totalChecks,
            'uptime_percentage' => $totalChecks > 0 ? round(($upChecks / $totalChecks) * 100, 2) : null,
            'average_response_time_ms' => $row->avg_response_time_ms !== null
                ? round((float) $row->avg_response_time_ms, 2)
                : null,
        ];
    }

    /**
     * @param  array<int, int>  $endpointIds
     * @return array<int, array<string, mixed>>
     */
    private function getResponseTimeSeries(array $endpointIds, CarbonInterface $since, string $range): array
    {
        $isPgsql = DB::getDriverName() === 'pgsql';

        if ($isPgsql) {
            $unit = $range === '7d' ? 'day' : 'hour';
            $bucketExpr = "date_trunc('{$unit}', checked_at)";
            $failedExpr = 'COUNT(*) FILTER (WHERE status = ?)';
        } else {
            $format = $range === '7d' ? '%Y-%m-%d 00:00:00' : '%Y-%m-%d %H:00:00';
            $bucketExpr = "strftime('{$format}', checked_at)";
            $failedExpr = 'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END)';
        }

        return MonitoringResult::query()
            ->whereIn('monitored_endpoint_id', $endpointIds)
            ->where('checked_at', '>=', $since)
            ->selectRaw("{$bucketExpr} as bucket")
            ->selectRaw('AVG(response_time_ms) as avg_response_time_ms')
            ->selectRaw('COUNT(*) as total_checks')
            ->selectRaw("{$failedExpr} as failed_checks", [MonitoringResult::STATUS_FAILED])
            ->groupByRaw($bucketExpr)
            ->orderBy('bucket')
            ->get()
            ->map(fn ($row): array => [
                'timestamp' => (string) $row->bucket,
                'avg_response_time_ms' => $row->avg_response_time_ms !== null
                    ? round((float) $row->avg_response_time_ms, 2)
                    : null,
                'total_checks' => (int) $row->total_checks,
                'failed_checks' => (int) $row->failed_checks,
            ])
            ->all();
    }
}

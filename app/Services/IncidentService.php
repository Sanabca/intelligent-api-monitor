<?php

namespace App\Services;

use App\Jobs\AnalyzeIncidentJob;
use App\Models\Incident;
use App\Models\MonitoredEndpoint;
use App\Models\MonitoringResult;
use App\Notifications\EndpointDownNotification;
use App\Notifications\EndpointRecoveredNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class IncidentService
{
    private const ALERT_COOLDOWN_MINUTES = 15;

    public function handleResult(MonitoredEndpoint $endpoint, MonitoringResult $result): void
    {
        DB::transaction(function () use ($endpoint, $result): void {
            /** @var MonitoredEndpoint $lockedEndpoint */
            $lockedEndpoint = MonitoredEndpoint::query()
                ->with('user')
                ->lockForUpdate()
                ->findOrFail($endpoint->id);

            if ($result->status === MonitoringResult::STATUS_FAILED) {
                $this->handleFailure($lockedEndpoint, $result);

                return;
            }

            $this->handleSuccess($lockedEndpoint, $result);
        });
    }

    private function handleFailure(MonitoredEndpoint $endpoint, MonitoringResult $result): void
    {
        $failures = $endpoint->consecutive_failures + 1;

        $endpoint->update([
            'last_checked_at' => $result->checked_at,
            'current_status' => MonitoredEndpoint::STATUS_DOWN,
            'consecutive_failures' => $failures,
        ]);

        if ($failures < $endpoint->failure_threshold) {
            return;
        }

        $activeIncident = $endpoint->activeIncident()->first();

        if ($activeIncident !== null) {
            $activeIncident->update([
                'consecutive_failures' => $failures,
                'error_summary' => $result->error_message ?? $activeIncident->error_summary,
            ]);

            return;
        }

        $incident = Incident::create([
            'monitored_endpoint_id' => $endpoint->id,
            'title' => "{$endpoint->name} – Downtime",
            'status' => Incident::STATUS_OPEN,
            'severity' => Incident::SEVERITY_CRITICAL,
            'error_summary' => $result->error_message,
            'consecutive_failures' => $failures,
            'opened_at' => $result->checked_at,
            'timeline' => [[
                'event' => 'opened',
                'message' => "Incident opened after {$failures} consecutive failure(s): ".($result->error_message ?? 'Unknown error'),
                'timestamp' => $result->checked_at->toIso8601String(),
            ]],
        ]);

        DB::afterCommit(function () use ($endpoint, $incident): void {
            DashboardService::invalidateForUser($endpoint->user_id);

            $cooldownKey = $this->cooldownKey($endpoint->id);
            if ($endpoint->user && Cache::add($cooldownKey, true, now()->addMinutes(self::ALERT_COOLDOWN_MINUTES))) {
                $endpoint->user->notify(new EndpointDownNotification($endpoint, $incident));
            }

            if ((string) config('ai.api_key') !== '') {
                AnalyzeIncidentJob::dispatch($incident);
            }
        });
    }

    private function handleSuccess(MonitoredEndpoint $endpoint, MonitoringResult $result): void
    {
        $endpointStatus = $result->status === MonitoringResult::STATUS_DEGRADED
            ? MonitoredEndpoint::STATUS_DEGRADED
            : MonitoredEndpoint::STATUS_HEALTHY;

        $endpoint->update([
            'last_checked_at' => $result->checked_at,
            'current_status' => $endpointStatus,
            'consecutive_failures' => 0,
        ]);

        $activeIncident = $endpoint->activeIncident()->first();

        if ($activeIncident === null) {
            return;
        }

        $timeline = $activeIncident->timeline ?? [];
        $timeline[] = [
            'event' => 'resolved',
            'message' => 'Endpoint recovered automatically on health check.',
            'timestamp' => $result->checked_at->toIso8601String(),
        ];

        $activeIncident->update([
            'status' => Incident::STATUS_RESOLVED,
            'resolved_at' => $result->checked_at,
            'timeline' => $timeline,
        ]);

        DB::afterCommit(function () use ($endpoint, $activeIncident): void {
            DashboardService::invalidateForUser($endpoint->user_id);
            Cache::forget($this->cooldownKey($endpoint->id));

            if ($endpoint->user) {
                $endpoint->user->notify(new EndpointRecoveredNotification($endpoint, $activeIncident));
            }
        });
    }

    private function cooldownKey(int $endpointId): string
    {
        return "alert:cooldown:endpoint:{$endpointId}";
    }
}

<?php

namespace App\Jobs;

use App\Models\MonitoredEndpoint;
use App\Models\MonitoringResult;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class CheckEndpointJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public MonitoredEndpoint $endpoint)
    {
    }

    public function handle(): void
    {
        $endpoint = $this->endpoint->fresh();

        if (! $endpoint || ! $endpoint->is_active) {
            return;
        }

        $checkedAt = now();
        $startedAt = hrtime(true);

        $httpStatus = null;
        $errorMessage = null;
        $metadata = [];

        try {
            $response = Http::timeout($endpoint->timeout_seconds)
                ->withoutRedirecting()
                ->get($endpoint->url);

            $responseTimeMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
            $httpStatus = $response->status();

            if ($httpStatus !== $endpoint->expected_status) {
                $status = MonitoringResult::STATUS_FAILED;
                $errorMessage = "Expected HTTP {$endpoint->expected_status}, received HTTP {$httpStatus}.";
                $metadata['body_excerpt'] = mb_substr($response->body(), 0, 500);
            } elseif ($responseTimeMs > $endpoint->latency_threshold_ms) {
                $status = MonitoringResult::STATUS_DEGRADED;
                $errorMessage = "Response time {$responseTimeMs}ms exceeded threshold of {$endpoint->latency_threshold_ms}ms.";
            } else {
                $status = MonitoringResult::STATUS_HEALTHY;
            }

            $metadata['content_type'] = $response->header('Content-Type');
        } catch (ConnectionException $e) {
            $responseTimeMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
            $status = MonitoringResult::STATUS_FAILED;
            $errorMessage = $e->getMessage();
        } catch (Throwable $e) {
            $responseTimeMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
            $status = MonitoringResult::STATUS_FAILED;
            $errorMessage = $e->getMessage();
        }

        MonitoringResult::create([
            'monitored_endpoint_id' => $endpoint->id,
            'status' => $status,
            'http_status' => $httpStatus,
            'response_time_ms' => $responseTimeMs,
            'error_message' => $errorMessage,
            'response_metadata' => $metadata !== [] ? $metadata : null,
            'checked_at' => $checkedAt,
        ]);

        $endpointStatus = match ($status) {
            MonitoringResult::STATUS_HEALTHY => MonitoredEndpoint::STATUS_HEALTHY,
            MonitoringResult::STATUS_DEGRADED => MonitoredEndpoint::STATUS_DEGRADED,
            default => MonitoredEndpoint::STATUS_DOWN,
        };

        $endpoint->update([
            'last_checked_at' => $checkedAt,
            'current_status' => $endpointStatus,
            'consecutive_failures' => $status === MonitoringResult::STATUS_FAILED
                ? $endpoint->consecutive_failures + 1
                : 0,
        ]);
    }
}

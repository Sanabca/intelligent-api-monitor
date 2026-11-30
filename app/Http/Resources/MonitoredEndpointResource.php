<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\MonitoredEndpoint */
class MonitoredEndpointResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'url' => $this->url,
            'method' => $this->method,
            'check_interval' => $this->check_interval,
            'timeout_seconds' => $this->timeout_seconds,
            'expected_status' => $this->expected_status,
            'failure_threshold' => $this->failure_threshold,
            'latency_threshold_ms' => $this->latency_threshold_ms,
            'is_active' => $this->is_active,
            'current_status' => $this->current_status,
            'consecutive_failures' => $this->consecutive_failures,
            'last_checked_at' => $this->last_checked_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

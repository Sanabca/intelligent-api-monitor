<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\MonitoringResult */
class MonitoringResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'monitored_endpoint_id' => $this->monitored_endpoint_id,
            'status' => $this->status,
            'http_status' => $this->http_status,
            'response_time_ms' => $this->response_time_ms,
            'error_message' => $this->error_message,
            'response_metadata' => $this->response_metadata,
            'checked_at' => $this->checked_at?->toIso8601String(),
        ];
    }
}

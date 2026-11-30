<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Incident */
class IncidentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'monitored_endpoint_id' => $this->monitored_endpoint_id,
            'endpoint' => new MonitoredEndpointResource($this->whenLoaded('monitoredEndpoint')),
            'title' => $this->title,
            'status' => $this->status,
            'severity' => $this->severity,
            'error_summary' => $this->error_summary,
            'consecutive_failures' => $this->consecutive_failures,
            'timeline' => $this->timeline ?? [],
            'analysis' => $this->whenLoaded('analysis', fn () => $this->analysis ? [
                'summary' => $this->analysis->summary,
                'root_causes' => $this->analysis->root_causes,
                'recommended_actions' => $this->analysis->recommended_actions,
                'severity_assessment' => $this->analysis->severity_assessment,
                'confidence' => $this->analysis->confidence,
                'retrieved_context' => $this->analysis->retrieved_context,
                'created_at' => $this->analysis->created_at?->toIso8601String(),
            ] : null),
            'opened_at' => $this->opened_at?->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

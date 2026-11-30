<?php

namespace App\Jobs;

use App\Models\Incident;
use App\Models\IncidentAnalysis;
use App\Models\MonitoringResult;
use App\Services\AI\IncidentAnalyzerService;
use App\Services\AI\KnowledgeRetriever;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AnalyzeIncidentJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60, 180];

    public int $timeout = 60;

    public function __construct(public Incident $incident)
    {
    }

    public function handle(
        KnowledgeRetriever $retriever,
        IncidentAnalyzerService $analyzer,
    ): void {
        $incident = $this->incident->fresh(['monitoredEndpoint', 'analysis']);

        if (! $incident || ! $incident->monitoredEndpoint || $incident->analysis !== null) {
            return;
        }

        $endpoint = $incident->monitoredEndpoint;

        $recentResults = MonitoringResult::query()
            ->where('monitored_endpoint_id', $endpoint->id)
            ->orderByDesc('checked_at')
            ->limit(5)
            ->get()
            ->map(fn (MonitoringResult $result): array => [
                'status' => $result->status,
                'http_status' => $result->http_status,
                'response_time_ms' => $result->response_time_ms,
                'error_message' => $result->error_message,
                'checked_at' => $result->checked_at?->toIso8601String(),
            ])
            ->all();

        $pastIncidents = Incident::query()
            ->with('analysis')
            ->where('monitored_endpoint_id', $endpoint->id)
            ->where('id', '!=', $incident->id)
            ->where('status', Incident::STATUS_RESOLVED)
            ->orderByDesc('opened_at')
            ->limit(3)
            ->get()
            ->map(fn (Incident $past): array => [
                'id' => $past->id,
                'title' => $past->title,
                'error_summary' => $past->error_summary,
                'opened_at' => $past->opened_at?->toIso8601String(),
                'resolved_at' => $past->resolved_at?->toIso8601String(),
                'previous_summary' => $past->analysis?->summary,
            ])
            ->all();

        $queryText = implode(' | ', array_filter([
            "Endpoint: {$endpoint->name}",
            $incident->error_summary ? "Error: {$incident->error_summary}" : null,
            isset($recentResults[0]['http_status']) ? "HTTP Status: {$recentResults[0]['http_status']}" : null,
            isset($recentResults[0]['response_time_ms']) ? "Latency: {$recentResults[0]['response_time_ms']}ms" : null,
        ]));

        $retrievedDocs = $retriever->retrieve($queryText, 4);

        $analysis = $analyzer->analyze($incident, $recentResults, $pastIncidents, $retrievedDocs);

        IncidentAnalysis::updateOrCreate(
            ['incident_id' => $incident->id],
            [
                'summary' => $analysis['summary'],
                'root_causes' => $analysis['root_causes'],
                'recommended_actions' => $analysis['recommended_actions'],
                'severity_assessment' => $analysis['severity_assessment'],
                'confidence' => $analysis['confidence'],
                'retrieved_context' => [
                    'knowledge_chunks' => array_map(fn (array $doc): array => [
                        'chunk_id' => $doc['chunk_id'],
                        'document_title' => $doc['document_title'],
                        'similarity' => $doc['similarity'],
                    ], $retrievedDocs),
                    'past_incident_ids' => array_column($pastIncidents, 'id'),
                ],
                'raw_response' => $analysis['raw_response'],
            ]
        );
    }
}

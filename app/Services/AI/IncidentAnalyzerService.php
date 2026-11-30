<?php

namespace App\Services\AI;

use App\Models\Incident;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class IncidentAnalyzerService
{
    /**
     * @param  array<int, array<string, mixed>>  $recentResults
     * @param  array<int, array<string, mixed>>  $pastIncidents
     * @param  array<int, array<string, mixed>>  $retrievedDocs
     * @return array{
     *     summary: string,
     *     root_causes: array<int, string>,
     *     recommended_actions: array<int, string>,
     *     severity_assessment: string,
     *     confidence: string,
     *     raw_response: string
     * }
     */
    public function analyze(
        Incident $incident,
        array $recentResults,
        array $pastIncidents,
        array $retrievedDocs,
    ): array {
        $apiKey = (string) config('ai.api_key');
        if ($apiKey === '') {
            throw new RuntimeException('AI API key is not configured (set OPENAI_API_KEY).');
        }

        $prompt = $this->buildPrompt($incident, $recentResults, $pastIncidents, $retrievedDocs);

        $response = Http::baseUrl((string) config('ai.base_url'))
            ->withToken($apiKey)
            ->timeout((int) config('ai.timeout'))
            ->post('/chat/completions', [
                'model' => config('ai.chat_model'),
                'temperature' => 0.2,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are an expert Site Reliability Engineer (SRE) assistant. '
                            .'Analyze the API incident strictly using the provided monitoring evidence, historical incidents, '
                            .'and retrieved troubleshooting runbooks. Respond ONLY with valid JSON containing keys: '
                            .'summary (string), possible_root_causes (array of strings), recommended_actions (array of strings), '
                            .'severity_assessment (low|medium|high|critical), confidence (low|medium|high).',
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt,
                    ],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('LLM API request failed: '.$response->body());
        }

        $content = (string) $response->json('choices.0.message.content', '');
        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('LLM response did not contain valid JSON.');
        }

        return [
            'summary' => (string) ($decoded['summary'] ?? 'Analysis unavailable.'),
            'root_causes' => array_values(array_map('strval', (array) ($decoded['possible_root_causes'] ?? []))),
            'recommended_actions' => array_values(array_map('strval', (array) ($decoded['recommended_actions'] ?? []))),
            'severity_assessment' => (string) ($decoded['severity_assessment'] ?? $incident->severity),
            'confidence' => (string) ($decoded['confidence'] ?? 'medium'),
            'raw_response' => $content,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $recentResults
     * @param  array<int, array<string, mixed>>  $pastIncidents
     * @param  array<int, array<string, mixed>>  $retrievedDocs
     */
    private function buildPrompt(
        Incident $incident,
        array $recentResults,
        array $pastIncidents,
        array $retrievedDocs,
    ): string {
        $endpoint = $incident->monitoredEndpoint;

        $payload = [
            'endpoint' => [
                'name' => $endpoint?->name,
                'url' => $endpoint?->url,
                'method' => $endpoint?->method,
                'expected_status' => $endpoint?->expected_status,
                'latency_threshold_ms' => $endpoint?->latency_threshold_ms,
            ],
            'incident' => [
                'id' => $incident->id,
                'title' => $incident->title,
                'error_summary' => $incident->error_summary,
                'consecutive_failures' => $incident->consecutive_failures,
                'opened_at' => $incident->opened_at?->toIso8601String(),
            ],
            'recent_checks' => $recentResults,
            'similar_past_incidents' => $pastIncidents,
            'retrieved_troubleshooting_guides' => $retrievedDocs,
        ];

        return "Analyze this API incident and return the structured JSON assessment:\n\n"
            .json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}

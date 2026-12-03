<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class EmbeddingService
{
    /**
     * @return array<int, float>
     */
    public function embed(string $text): array
    {
        $vectors = $this->embedBatch([$text]);

        return $vectors[0];
    }

    /**
     * @param  array<int, string>  $texts
     * @return array<int, array<int, float>>
     */
    public function embedBatch(array $texts): array
    {
        if ($texts === []) {
            return [];
        }

        $apiKey = (string) config('ai.api_key');
        if ($apiKey === '') {
            throw new RuntimeException('AI API key is not configured (set OPENAI_API_KEY).');
        }

        $payload = [
            'model' => config('ai.embedding_model'),
            'input' => array_values($texts),
        ];

        $dimensions = (int) config('ai.embedding_dimensions');
        if ($dimensions > 0) {
            $payload['dimensions'] = $dimensions;
        }

        $response = Http::baseUrl((string) config('ai.base_url'))
            ->withToken($apiKey)
            ->timeout((int) config('ai.timeout'))
            ->post('/embeddings', $payload);

        if ($response->failed()) {
            throw new RuntimeException('Embedding API request failed: '.$response->body());
        }

        $data = $response->json('data');
        if (! is_array($data)) {
            throw new RuntimeException('Invalid embedding API response format.');
        }

        usort($data, fn (array $a, array $b): int => ($a['index'] ?? 0) <=> ($b['index'] ?? 0));

        return array_map(
            fn (array $item): array => array_map('floatval', $item['embedding'] ?? []),
            $data
        );
    }

    /**
     * @param  array<int, float>  $embedding
     */
    public static function toVectorLiteral(array $embedding): string
    {
        return '['.implode(',', $embedding).']';
    }
}

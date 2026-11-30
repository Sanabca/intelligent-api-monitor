<?php

namespace App\Services\AI;

use App\Models\KnowledgeChunk;
use Illuminate\Support\Facades\DB;

class KnowledgeRetriever
{
    public function __construct(private readonly EmbeddingService $embeddingService)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function retrieve(string $query, int $limit = 5): array
    {
        $queryEmbedding = $this->embeddingService->embed($query);

        if (DB::getDriverName() === 'pgsql') {
            return $this->retrieveViaPgvector($queryEmbedding, $limit);
        }

        return $this->retrieveInMemory($queryEmbedding, $limit);
    }

    /**
     * @param  array<int, float>  $queryEmbedding
     * @return array<int, array<string, mixed>>
     */
    private function retrieveViaPgvector(array $queryEmbedding, int $limit): array
    {
        $vectorLiteral = EmbeddingService::toVectorLiteral($queryEmbedding);

        $rows = DB::table('knowledge_chunks')
            ->join('knowledge_documents', 'knowledge_documents.id', '=', 'knowledge_chunks.knowledge_document_id')
            ->whereNotNull('knowledge_chunks.embedding')
            ->select([
                'knowledge_chunks.id as chunk_id',
                'knowledge_documents.title as document_title',
                'knowledge_documents.category',
                'knowledge_chunks.content',
            ])
            ->selectRaw('1 - (knowledge_chunks.embedding <=> ?::vector) as similarity', [$vectorLiteral])
            ->orderByRaw('knowledge_chunks.embedding <=> ?::vector', [$vectorLiteral])
            ->limit($limit)
            ->get();

        return $rows->map(fn (object $row): array => [
            'chunk_id' => (int) $row->chunk_id,
            'document_title' => $row->document_title,
            'category' => $row->category,
            'content' => $row->content,
            'similarity' => round((float) $row->similarity, 4),
        ])->all();
    }

    /**
     * @param  array<int, float>  $queryEmbedding
     * @return array<int, array<string, mixed>>
     */
    private function retrieveInMemory(array $queryEmbedding, int $limit): array
    {
        $chunks = KnowledgeChunk::query()
            ->with('document')
            ->whereNotNull('embedding')
            ->get();

        return $chunks
            ->map(function (KnowledgeChunk $chunk) use ($queryEmbedding): array {
                $similarity = $this->cosineSimilarity($queryEmbedding, $chunk->embedding ?? []);

                return [
                    'chunk_id' => $chunk->id,
                    'document_title' => $chunk->document?->title ?? 'Unknown',
                    'category' => $chunk->document?->category ?? 'general',
                    'content' => $chunk->content,
                    'similarity' => round($similarity, 4),
                ];
            })
            ->sortByDesc('similarity')
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * @param  array<int, float>  $a
     * @param  array<int, float>  $b
     */
    private function cosineSimilarity(array $a, array $b): float
    {
        if ($a === [] || count($a) !== count($b)) {
            return 0.0;
        }

        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        foreach ($a as $i => $valA) {
            $valB = (float) $b[$i];
            $dot += $valA * $valB;
            $normA += $valA * $valA;
            $normB += $valB * $valB;
        }

        $denominator = sqrt($normA) * sqrt($normB);

        return $denominator > 0.0 ? $dot / $denominator : 0.0;
    }
}

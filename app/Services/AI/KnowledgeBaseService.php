<?php

namespace App\Services\AI;

use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use Illuminate\Support\Facades\DB;

class KnowledgeBaseService
{
    public function __construct(private readonly EmbeddingService $embeddingService)
    {
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function ingestDocument(
        string $title,
        string $category,
        string $content,
        array $metadata = [],
    ): KnowledgeDocument {
        $normalized = trim($content);
        $hash = hash('sha256', "{$title}\n{$category}\n{$normalized}");

        $existing = KnowledgeDocument::query()->where('content_hash', $hash)->first();
        if ($existing !== null) {
            return $existing;
        }

        $chunks = $this->chunkText($normalized);
        $embeddings = $this->embeddingService->embedBatch($chunks);

        return DB::transaction(function () use ($title, $category, $normalized, $hash, $metadata, $chunks, $embeddings): KnowledgeDocument {
            $document = KnowledgeDocument::query()->updateOrCreate(
                ['title' => $title, 'category' => $category],
                [
                    'content' => $normalized,
                    'content_hash' => $hash,
                    'metadata' => $metadata !== [] ? $metadata : null,
                ]
            );

            $document->chunks()->delete();

            foreach ($chunks as $index => $chunkContent) {
                KnowledgeChunk::create([
                    'knowledge_document_id' => $document->id,
                    'chunk_index' => $index,
                    'content' => $chunkContent,
                    'embedding' => $embeddings[$index] ?? null,
                ]);
            }

            return $document->load('chunks');
        });
    }

    /**
     * Split text into ~350-token (~1400-char) chunks with overlap.
     *
     * @return array<int, string>
     */
    public function chunkText(string $text, int $maxChars = 1400, int $overlapChars = 150): array
    {
        $paragraphs = preg_split('/\R{2,}/', trim($text)) ?: [];
        $chunks = [];
        $current = '';

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }

            if (mb_strlen($current) + mb_strlen($paragraph) + 2 <= $maxChars) {
                $current = $current === '' ? $paragraph : "{$current}\n\n{$paragraph}";

                continue;
            }

            if ($current !== '') {
                $chunks[] = $current;
                $overlap = mb_substr($current, -$overlapChars);
                $current = "{$overlap}\n\n{$paragraph}";
            } else {
                // Single paragraph exceeds maxChars; hard-split it.
                $offset = 0;
                $length = mb_strlen($paragraph);
                while ($offset < $length) {
                    $chunks[] = mb_substr($paragraph, $offset, $maxChars);
                    $offset += max(1, $maxChars - $overlapChars);
                }
                $current = '';
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }
}

<?php

namespace App\Console\Commands;

use App\Services\AI\KnowledgeBaseService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class IngestKnowledgeBase extends Command
{
    protected $signature = 'kb:ingest {--path= : Directory of markdown knowledge base files}';

    protected $description = 'Chunk, embed, and ingest troubleshooting guides into pgvector';

    public function handle(KnowledgeBaseService $knowledgeBase): int
    {
        $directory = $this->option('path') ?: resource_path('knowledge_base');

        if (! File::isDirectory($directory)) {
            $this->error("Directory not found: {$directory}");

            return self::FAILURE;
        }

        $files = File::glob($directory.DIRECTORY_SEPARATOR.'*.md');
        if ($files === []) {
            $this->warn('No markdown files found to ingest.');

            return self::SUCCESS;
        }

        $count = 0;
        foreach ($files as $file) {
            $content = File::get($file);
            $filename = pathinfo($file, PATHINFO_FILENAME);
            $title = Str::of($filename)->replace(['-', '_'], ' ')->title()->toString();

            if (preg_match('/^#\s+(.+)$/m', $content, $matches) === 1) {
                $title = trim($matches[1]);
            }

            $category = Str::before($filename, '-');

            $document = $knowledgeBase->ingestDocument($title, $category, $content, [
                'source_file' => basename($file),
            ]);

            $this->line("Ingested: {$document->title} ({$document->chunks()->count()} chunks)");
            $count++;
        }

        $this->info("Completed ingestion for {$count} document(s).");

        return self::SUCCESS;
    }
}

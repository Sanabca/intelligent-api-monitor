<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('knowledge_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('knowledge_document_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('chunk_index');
            $table->text('content');
            if (Illuminate\Support\Facades\DB::getDriverName() === 'pgsql') {
                $table->vector('embedding', dimensions: (int) config('ai.embedding_dimensions', 1536))->nullable();
            } else {
                $table->json('embedding')->nullable();
            }
            $table->timestamps();

            $table->unique(['knowledge_document_id', 'chunk_index']);
        });

        if (Illuminate\Support\Facades\DB::getDriverName() === 'pgsql') {
            Illuminate\Support\Facades\DB::statement(
                'CREATE INDEX knowledge_chunks_embedding_hnsw_idx ON knowledge_chunks USING hnsw (embedding vector_cosine_ops)'
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('knowledge_chunks');
    }
};

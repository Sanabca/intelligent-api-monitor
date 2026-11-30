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
        Schema::create('incident_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('summary');
            $table->jsonb('root_causes')->nullable();
            $table->jsonb('recommended_actions')->nullable();
            $table->string('severity_assessment', 30)->nullable();
            $table->string('confidence', 30)->nullable();
            $table->jsonb('retrieved_context')->nullable();
            $table->text('raw_response')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incident_analyses');
    }
};

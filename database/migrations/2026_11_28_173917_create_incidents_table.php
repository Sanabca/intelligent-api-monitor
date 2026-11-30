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
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitored_endpoint_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('status', 20)->default('open');
            $table->string('severity', 20)->default('critical');
            $table->text('error_summary')->nullable();
            $table->unsignedInteger('consecutive_failures')->default(1);
            $table->jsonb('timeline')->nullable();
            $table->timestamp('opened_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['monitored_endpoint_id', 'status']);
            $table->index(['status', 'opened_at']);
        });

        Illuminate\Support\Facades\DB::statement(
            "CREATE UNIQUE INDEX incidents_one_active_per_endpoint ON incidents (monitored_endpoint_id) WHERE status IN ('open', 'investigating')"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};

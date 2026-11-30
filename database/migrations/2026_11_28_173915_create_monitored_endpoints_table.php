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
        Schema::create('monitored_endpoints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('url', 2048);
            $table->string('method', 10)->default('GET');
            $table->unsignedInteger('check_interval')->default(60);
            $table->unsignedInteger('timeout_seconds')->default(10);
            $table->unsignedSmallInteger('expected_status')->default(200);
            $table->unsignedSmallInteger('failure_threshold')->default(3);
            $table->unsignedInteger('latency_threshold_ms')->default(2000);
            $table->boolean('is_active')->default(true);
            $table->string('current_status', 20)->default('unknown');
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'last_checked_at']);
            $table->index(['user_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monitored_endpoints');
    }
};

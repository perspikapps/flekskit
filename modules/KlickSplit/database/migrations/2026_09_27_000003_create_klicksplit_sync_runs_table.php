<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('klicksplit_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mapping_id')->constrained('klicksplit_mappings')->cascadeOnDelete();
            $table->string('direction');
            $table->string('trigger');
            $table->string('status')->default('queued');
            $table->string('source_ref')->nullable();
            $table->string('source_sha', 40)->nullable();
            $table->string('result_sha', 40)->nullable();
            $table->string('pull_request_url')->nullable();
            $table->longText('log')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['mapping_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('klicksplit_sync_runs');
    }
};

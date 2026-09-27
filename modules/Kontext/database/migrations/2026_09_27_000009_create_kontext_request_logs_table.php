<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the kontext_request_logs table used for usage metering and quotas.
     */
    public function up(): void
    {
        Schema::create('kontext_request_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained('kontext_servers')->cascadeOnDelete();
            $table->foreignId('api_key_id')->nullable()->constrained('kontext_api_keys')->nullOnDelete();
            $table->foreignId('oauth_token_id')->nullable()->constrained('kontext_oauth_tokens')->nullOnDelete();
            $table->string('method');
            $table->string('target')->nullable();
            $table->string('status');
            $table->integer('error_code')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['server_id', 'created_at']);
            $table->index(['api_key_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontext_request_logs');
    }
};

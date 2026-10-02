<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the kontext_servers table: one row per hosted MCP server (endpoint /mcp/{slug}).
     */
    public function up(): void
    {
        Schema::create('kontext_servers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('instructions')->nullable();
            $table->string('version')->default('1.0.0');
            $table->string('visibility')->default('private');
            $table->string('auth_mode')->default('api_key');
            $table->string('runtime')->default('builtin');
            $table->unsignedInteger('rate_limit_per_minute')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['visibility', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontext_servers');
    }
};

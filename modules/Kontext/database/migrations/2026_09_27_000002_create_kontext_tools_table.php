<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the kontext_tools table: built-in tool definitions, or the introspected tool cache of container servers.
     */
    public function up(): void
    {
        Schema::create('kontext_tools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained('kontext_servers')->cascadeOnDelete();
            $table->string('name');
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->json('input_schema')->nullable();
            $table->string('handler_type')->default('static');
            $table->text('handler_config')->nullable();
            $table->json('annotations')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->unique(['server_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontext_tools');
    }
};

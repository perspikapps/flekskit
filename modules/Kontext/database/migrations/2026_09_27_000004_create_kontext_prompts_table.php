<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the kontext_prompts table: prompt templates exposed by built-in servers.
     */
    public function up(): void
    {
        Schema::create('kontext_prompts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained('kontext_servers')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('arguments')->nullable();
            $table->longText('template')->nullable();
            $table->boolean('is_upstream')->default(false);
            $table->timestamps();

            $table->unique(['server_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontext_prompts');
    }
};

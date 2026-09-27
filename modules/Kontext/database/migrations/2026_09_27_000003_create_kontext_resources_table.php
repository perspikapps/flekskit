<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the kontext_resources table: static MCP resources exposed by built-in servers.
     */
    public function up(): void
    {
        Schema::create('kontext_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained('kontext_servers')->cascadeOnDelete();
            $table->string('uri');
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('mime_type')->default('text/plain');
            $table->longText('content')->nullable();
            $table->boolean('is_upstream')->default(false);
            $table->timestamps();

            $table->unique(['server_id', 'uri']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontext_resources');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the kontext_server_env table: encrypted environment variables injected into containers.
     */
    public function up(): void
    {
        Schema::create('kontext_server_env', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained('kontext_servers')->cascadeOnDelete();
            $table->string('key');
            $table->text('value')->nullable();
            $table->boolean('is_secret')->default(true);
            $table->timestamps();

            $table->unique(['server_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontext_server_env');
    }
};

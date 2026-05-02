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
        $table = config('github-app.table_names.webhook_logs', 'github_webhook_logs');

        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create($table, function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_id')->constrained(config('github-app.table_names.apps', 'github_apps'))->cascadeOnDelete();
            $table->unsignedBigInteger('installation_id')->nullable()->index();
            $table->unsignedBigInteger('repository_id')->nullable()->index();
            $table->string('event_type');
            $table->string('delivery_id')->nullable();
            $table->json('payload')->nullable();
            $table->boolean('is_blocked')->default(false);
            $table->timestamps();
            $table->index(['app_id', 'event_type']);
            $table->index(['repository_id', 'event_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('github-app.table_names.webhook_logs', 'github_webhook_logs'));
    }
};

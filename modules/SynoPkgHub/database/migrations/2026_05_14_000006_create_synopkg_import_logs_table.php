<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the synopkg_import_logs table.
     *
     * Records every import attempt so operators can audit what was imported,
     * when, by what trigger, and whether any errors occurred.
     */
    public function up(): void
    {
        Schema::create('synopkg_import_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('github_repository_id')
                ->constrained('synopkg_github_repositories')
                ->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('release_tag');
            $table->string('triggered_by');
            $table->unsignedInteger('packages_found')->default(0);
            $table->unsignedInteger('builds_created')->default(0);
            $table->boolean('missing_flag')->default(false);
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index('github_repository_id');
            $table->index('team_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('synopkg_import_logs');
    }
};

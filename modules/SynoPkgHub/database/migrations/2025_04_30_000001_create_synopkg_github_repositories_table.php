<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the synopkg_github_repositories table.
     *
     * This table stores GitHub repository declarations scoped to a team.
     * The unique constraint on (team_id, url) prevents duplicate declarations
     * within the same team while allowing the same repository URL to be
     * declared by multiple teams.
     */
    public function up(): void
    {
        Schema::create('synopkg_github_repositories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('url');
            $table->string('name')->nullable();
            $table->timestamps();

            $table->unique(['team_id', 'url']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('synopkg_github_repositories');
    }
};

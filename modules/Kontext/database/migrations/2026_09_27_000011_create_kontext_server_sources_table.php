<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the kontext_server_sources table: what a container server runs (npm / PyPI package or GitHub repo).
     */
    public function up(): void
    {
        Schema::create('kontext_server_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->unique()->constrained('kontext_servers')->cascadeOnDelete();
            $table->string('type');
            $table->string('package')->nullable();
            $table->string('version')->nullable();
            $table->json('args')->nullable();
            $table->foreignId('github_repository_id')->nullable()
                ->constrained(config('github-app.table_names.repositories', 'github_repositories'))
                ->nullOnDelete();
            $table->string('ref')->nullable();
            $table->string('build_strategy')->nullable();
            $table->string('dockerfile_path')->nullable();
            $table->string('command')->nullable();
            $table->string('transport')->default('stdio');
            $table->unsignedInteger('container_port')->nullable();
            $table->boolean('auto_deploy_on_release')->default(false);
            $table->string('size')->default('small');
            $table->foreignId('preferred_host_id')->nullable()->constrained('kontext_runtime_hosts')->nullOnDelete();
            $table->string('region')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontext_server_sources');
    }
};

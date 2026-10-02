<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the kontext_deployments table: one row per build + run of a container server.
     */
    public function up(): void
    {
        Schema::create('kontext_deployments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained('kontext_servers')->cascadeOnDelete();
            $table->foreignId('host_id')->nullable()->constrained('kontext_runtime_hosts')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('source_snapshot')->nullable();
            $table->string('image_ref')->nullable();
            $table->string('status')->default('pending');
            $table->string('external_id')->nullable();
            $table->string('fly_app')->nullable();
            $table->string('internal_url')->nullable();
            $table->text('upstream_token')->nullable();
            $table->longText('build_log')->nullable();
            $table->text('error')->nullable();
            $table->string('triggered_by')->default('user');
            $table->string('release_tag')->nullable();
            $table->unsignedInteger('restart_count')->default(0);
            $table->boolean('is_current')->default(false);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['server_id', 'is_current']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontext_deployments');
    }
};

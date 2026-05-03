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
        $appsTable = config('github-app.table_names.apps', 'github_apps');

        if (Schema::hasTable($appsTable)) {
            return;
        }

        Schema::create($appsTable, function (Blueprint $table) {
            // id = GitHub numeric App ID (set explicitly, not auto-incremented)
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('name');
            $table->string('client_id')->unique();
            $table->text('client_secret');
            $table->text('webhook_secret')->nullable();
            $table->text('private_key')->nullable();
            $table->json('metadata')->nullable();
            // $table->boolean('is_active')->default(false); // Deprecated: now computed in model accessor
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('github-app.table_names.apps', 'github_apps'));
    }
};

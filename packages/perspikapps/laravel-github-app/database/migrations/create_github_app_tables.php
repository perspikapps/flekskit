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
        Schema::create(config('github-app.table_names.apps', 'github_apps'), function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('client_id')->unique();
            $table->text('client_secret');
            $table->text('webhook_secret')->nullable();
            $table->string('app_id')->nullable();
            $table->text('private_key')->nullable();
            $table->json('metadata')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create(config('github-app.table_names.installations', 'github_installations'), function (Blueprint $table) {
            $table->id();
            $table->foreignId('github_app_id')->constrained(config('github-app.table_names.apps', 'github_apps'))->onDelete('cascade');
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('installation_id')->nullable();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->string('target_type')->nullable()->comment('Can be user or organization');
            $table->string('target_id')->nullable()->comment('GitHub ID of the user or organization');
            $table->json('metadata')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('installed_at')->nullable();
            $table->timestamp('uninstalled_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('github-app.table_names.installations', 'github_installations'));
        Schema::dropIfExists(config('github-app.table_names.apps', 'github_apps'));
    }
};

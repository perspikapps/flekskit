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
        Schema::create('monkey_monitoring_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('action_type', ['remove_tokens', 'reward_tokens']);
            $table->decimal('threshold_balance', 20, 2)->nullable();
            $table->integer('inactivity_days')->nullable();
            $table->decimal('action_amount', 20, 2)->nullable();
            $table->decimal('action_percentage', 5, 2)->nullable();
            $table->integer('warning_days')->nullable();
            $table->enum('frequency', ['daily', 'weekly', 'monthly'])->default('daily');
            $table->boolean('is_enabled')->default(true);
            $table->json('excluded_users')->nullable();
            $table->timestamps();

            $table->index('is_enabled');
            $table->index('action_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monkey_monitoring_rules');
    }
};

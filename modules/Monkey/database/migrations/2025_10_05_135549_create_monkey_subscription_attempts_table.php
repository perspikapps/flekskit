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
        Schema::create('monkey_subscription_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('monkey_subscriptions')->onDelete('cascade');
            $table->integer('attempt_number');
            $table->decimal('amount', 20, 2);
            $table->enum('status', ['success', 'failed']);
            $table->text('failure_reason')->nullable();
            $table->timestamp('attempted_at');
            $table->timestamps();

            $table->index(['subscription_id', 'attempted_at']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monkey_subscription_attempts');
    }
};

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
        Schema::create('monkey_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('package_name');
            $table->decimal('amount', 20, 2);
            $table->enum('status', ['active', 'pending_retry', 'suspended', 'cancelled'])->default('active');
            $table->timestamp('last_payment_at')->nullable();
            $table->timestamp('next_payment_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            // Ensure one active subscription per user
            $table->unique(['user_id', 'status'], 'unique_active_subscription')
                ->where('status', 'active');
            $table->index('status');
            $table->index('next_payment_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monkey_subscriptions');
    }
};

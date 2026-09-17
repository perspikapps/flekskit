<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the GitKlue purchases table.
 *
 * @description One row per completed Paddle transaction, linking the buyer to
 *              what the payment unlocked: a repository slot, or a lifetime tier.
 *              `paddle_transaction_id` is unique so replayed webhooks are inert.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gitklue_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('repo_id')->nullable()->constrained('gitklue_repos')->nullOnDelete();
            $table->string('paddle_transaction_id');
            $table->string('product', 32);
            $table->unsignedInteger('amount_cents')->default(0);
            $table->string('currency', 3)->default('EUR');
            $table->string('status', 32)->default('completed');
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('paddle_transaction_id');
            $table->index(['user_id', 'product']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gitklue_purchases');
    }
};

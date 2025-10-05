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
        Schema::create('monkey_rule_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rule_id')->constrained('monkey_monitoring_rules')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->decimal('amount', 20, 2);
            $table->text('details')->nullable();
            $table->boolean('notification_sent')->default(false);
            $table->timestamps();

            $table->index(['rule_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monkey_rule_executions');
    }
};

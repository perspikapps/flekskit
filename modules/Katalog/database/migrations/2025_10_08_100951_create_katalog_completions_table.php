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
        Schema::create('katalog_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('completable_type'); // Task or Program
            $table->unsignedBigInteger('completable_id');
            $table->integer('duration_minutes'); // Actual time spent
            $table->boolean('successful')->default(true); // Completed vs abandoned
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            
            $table->index(['completable_type', 'completable_id']);
            $table->index('completed_at'); // For NPV calculations and trends
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('katalog_completions');
    }
};

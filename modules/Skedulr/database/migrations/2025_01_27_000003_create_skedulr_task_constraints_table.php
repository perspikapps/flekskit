<?php

namespace Modules\Skedulr\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration for creating the skedulr_task_constraints table
 * 
 * @description Creates table for storing various task constraints (time, duration, etc.)
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('skedulr_task_constraints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('skedulr_tasks')->onDelete('cascade');
            
            // Constraint type: start_not_before, start_not_after, end_not_before, end_not_after, 
            // must_start_on, must_finish_on, min_duration, max_duration
            $table->string('constraint_type');
            
            // Reference: can be absolute date/time or relative to another task
            $table->foreignId('reference_task_id')->nullable()->constrained('skedulr_tasks')->onDelete('cascade');
            $table->dateTime('reference_date')->nullable();
            $table->integer('reference_value')->nullable(); // For duration constraints (in minutes)
            
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes for performance
            $table->index(['task_id', 'constraint_type']);
            $table->index('constraint_type');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skedulr_task_constraints');
    }
};

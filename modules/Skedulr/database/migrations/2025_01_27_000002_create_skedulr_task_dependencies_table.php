<?php

namespace Modules\Skedulr\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration for creating the skedulr_task_dependencies table
 * 
 * @description Creates many-to-many relationship table for task dependencies (predecessor/successor)
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('skedulr_task_dependencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('skedulr_tasks')->onDelete('cascade');
            $table->foreignId('depends_on_task_id')->constrained('skedulr_tasks')->onDelete('cascade');
            $table->string('dependency_type')->default('finish_to_start'); // finish_to_start, start_to_start, finish_to_finish, start_to_finish
            $table->integer('lag_minutes')->default(0); // Time lag between tasks (can be negative for lead time)
            $table->timestamps();

            // Prevent duplicate dependencies
            $table->unique(['task_id', 'depends_on_task_id']);
            
            // Indexes for performance
            $table->index('task_id');
            $table->index('depends_on_task_id');
            $table->index('dependency_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skedulr_task_dependencies');
    }
};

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
        Schema::create('reflekt_hierarchy_links', function (Blueprint $table) {
            $table->id();
            
            // Link relationships
            $table->foreignId('parent_task_id')->constrained('reflekt_tasks')->onDelete('cascade');
            $table->foreignId('child_task_id')->constrained('reflekt_tasks')->onDelete('cascade');
            
            // Session tracking
            $table->foreignId('session_id')->constrained('reflekt_sessions')->onDelete('cascade');
            
            // Link metadata
            $table->enum('link_type', ['refined_new', 'linked_existing'])->default('refined_new');
            $table->enum('status', ['active', 'deprecated'])->default('active');
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index('parent_task_id');
            $table->index('child_task_id');
            $table->index('session_id');
            $table->index(['parent_task_id', 'child_task_id']); // Composite index for relationship queries
            $table->index('status');
            
            // Prevent duplicate links within the same session (but allow across sessions)
            // Note: We intentionally allow multiple sessions to create the same parent-child link
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reflekt_hierarchy_links');
    }
};

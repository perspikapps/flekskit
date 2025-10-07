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
        Schema::create('reflekt_tasks', function (Blueprint $table) {
            $table->id();
            
            // Task structure fields (actionable format)
            $table->string('title'); // Full actionable title: [Verb] [Outcome] to achieve [Objective]
            $table->string('verb'); // Infinite verb form (e.g., "Implement", "Design")
            $table->text('outcome'); // Immediate deliverable/result
            $table->text('objective'); // Long-term goal
            $table->text('context'); // 3-5 lines explaining scope, importance, success criteria
            
            // Status and lifecycle
            $table->enum('status', ['candidate', 'selected'])->default('candidate');
            $table->foreignId('session_id')->nullable()->constrained('reflekt_sessions')->onDelete('cascade');
            
            // Hierarchy relationships
            $table->foreignId('parent_task_id')->nullable()->constrained('reflekt_tasks')->onDelete('cascade');
            
            // Link convergence tracking
            $table->unsignedInteger('link_convergence_count')->default(0); // Number of incoming hierarchy links
            $table->timestamp('last_linked_at')->nullable(); // Recency factor for weighting
            
            // Semantic matching metadata
            $table->json('matching_metadata')->nullable(); // Store LLM matching scores, synonym matches, etc.
            
            // Ownership
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes for performance
            $table->index('status');
            $table->index('session_id');
            $table->index('parent_task_id');
            $table->index('link_convergence_count');
            $table->index('created_by');
            $table->index(['status', 'link_convergence_count']); // Compound index for matching queries
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reflekt_tasks');
    }
};

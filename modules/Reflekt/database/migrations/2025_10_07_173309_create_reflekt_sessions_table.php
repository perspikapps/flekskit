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
        Schema::create('reflekt_sessions', function (Blueprint $table) {
            $table->id();
            
            // Session identification
            $table->string('session_identifier')->unique(); // Unique identifier for this exploration session
            
            // Root objective
            $table->text('root_objective'); // The original objective that started this exploration
            
            // Session metadata
            $table->enum('status', ['active', 'committed', 'expired'])->default('active');
            $table->timestamp('committed_at')->nullable(); // When the session was committed via Play button
            $table->timestamp('expires_at')->nullable(); // Auto-cleanup timestamp (default: 24 hours)
            
            // Ownership
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            
            $table->timestamps();
            
            // Indexes
            $table->index('status');
            $table->index('user_id');
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reflekt_sessions');
    }
};

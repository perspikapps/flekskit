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
        Schema::create('reflekt_synonyms', function (Blueprint $table) {
            $table->id();
            
            // Synonym data
            $table->string('term'); // The term to be matched
            $table->string('synonym'); // The synonym of the term
            $table->enum('type', ['verb', 'outcome', 'objective']); // What type of term this is
            
            // Metadata
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('usage_count')->default(0); // Track how often this mapping is used
            
            // Ownership
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            
            $table->timestamps();
            
            // Indexes
            $table->index('term');
            $table->index('synonym');
            $table->index('type');
            $table->index('is_active');
            $table->index(['term', 'type']); // Composite index for efficient lookups
            
            // Ensure unique term-synonym-type combinations
            $table->unique(['term', 'synonym', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reflekt_synonyms');
    }
};

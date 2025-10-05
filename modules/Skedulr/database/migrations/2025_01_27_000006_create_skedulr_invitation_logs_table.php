<?php

namespace Modules\Skedulr\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration for creating the skedulr_invitation_logs table
 * 
 * @description Creates table for tracking calendar invitation processing decisions
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('skedulr_invitation_logs', function (Blueprint $table) {
            $table->id();
            
            // Invitation details
            $table->string('uid')->unique(); // iCal UID
            $table->string('summary');
            $table->text('description')->nullable();
            $table->dateTime('event_start');
            $table->dateTime('event_end');
            
            // Email details
            $table->string('from_email');
            $table->string('to_email');
            $table->text('raw_ical')->nullable(); // Store full iCal for reference
            
            // Processing decision
            $table->string('decision'); // accepted, declined, error
            $table->text('decision_reason')->nullable(); // Why accepted/declined
            $table->json('conflicts')->nullable(); // List of conflicting tasks/events
            
            // Response
            $table->boolean('response_sent')->default(false);
            $table->dateTime('response_sent_at')->nullable();
            $table->text('response_error')->nullable();
            
            // Created event (if accepted)
            $table->foreignId('calendar_event_id')->nullable()->constrained('skedulr_calendar_events')->onDelete('set null');
            
            $table->timestamps();

            // Indexes
            $table->index('uid');
            $table->index('decision');
            $table->index(['event_start', 'event_end']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skedulr_invitation_logs');
    }
};

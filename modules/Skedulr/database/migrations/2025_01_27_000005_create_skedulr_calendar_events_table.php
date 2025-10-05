<?php

namespace Modules\Skedulr\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration for creating the skedulr_calendar_events table
 * 
 * @description Creates table for storing events from external calendars
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('skedulr_calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('external_calendar_id')->constrained('skedulr_external_calendars')->onDelete('cascade');
            
            // Event details
            $table->string('uid')->unique(); // Unique identifier from iCal
            $table->string('summary'); // Event title
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            
            // Timing
            $table->dateTime('start_date');
            $table->dateTime('end_date');
            $table->boolean('all_day')->default(false);
            $table->string('timezone')->nullable();
            
            // Recurrence
            $table->text('recurrence_rule')->nullable(); // RRULE from iCal
            $table->dateTime('recurrence_end')->nullable();
            
            // Participants
            $table->json('organizer')->nullable();
            $table->json('attendees')->nullable();
            
            // Status
            $table->string('status')->default('confirmed'); // confirmed, tentative, cancelled
            $table->integer('sequence')->default(0); // Version number for updates
            
            // Additional metadata
            $table->json('metadata')->nullable();
            $table->timestamps();

            // Indexes for performance
            $table->index(['external_calendar_id', 'start_date', 'end_date']);
            $table->index(['start_date', 'end_date']);
            $table->index('status');
            $table->index('uid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skedulr_calendar_events');
    }
};

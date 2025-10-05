<?php

namespace Modules\Skedulr\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration for creating the skedulr_external_calendars table
 * 
 * @description Creates table for managing external iCal calendar subscriptions
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('skedulr_external_calendars', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('ical_url');
            $table->string('color')->default('#3B82F6'); // Display color
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // Owner
            
            // Sync settings
            $table->string('sync_frequency')->default('hourly'); // manual, hourly, daily
            $table->dateTime('last_synced_at')->nullable();
            $table->dateTime('next_sync_at')->nullable();
            
            // Status
            $table->boolean('is_active')->default(true);
            $table->text('last_sync_error')->nullable();
            $table->integer('sync_failure_count')->default(0);
            
            // Credentials if needed (encrypted)
            $table->text('auth_username')->nullable();
            $table->text('auth_password')->nullable();
            
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index(['user_id', 'is_active']);
            $table->index('next_sync_at');
            $table->index('sync_frequency');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skedulr_external_calendars');
    }
};

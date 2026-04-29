<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create Tasks Table Migration
 *
 * This migration creates the tasks table with proper relationships to users and teams.
 * Following Laravel best practices with foreign key constraints and proper indexing.
 *
 * @description Creates the tasks table with name, description, team, and user relationships
 */
return new class() extends Migration {
    /**
     * Run the migrations.
     *
     * Creates the tasks table with:
     * - Primary key (id)
     * - Task name (required)
     * - Task description (optional, text field for longer descriptions)
     * - Team relationship (optional foreign key to teams table)
     * - User relationship (optional foreign key to users table)
     * - Timestamps (created_at, updated_at)
     *
     * Foreign key constraints ensure referential integrity while allowing
     * NULL values for optional relationships.
     */
    public function up(): void
    {
        Schema::create('tasks', static function (Blueprint $table): void {
            $table->id();
            $table->string('name')->comment('The name/title of the task');
            $table->text('description')->nullable()->comment('Detailed description of the task');

            // Team relationship - optional, allows tasks to be assigned to teams
            $table->foreignId('team_id')
                ->nullable()
                ->constrained('teams')
                ->onUpdate('cascade')
                ->onDelete('set null')
                ->comment('ID of the team this task belongs to');

            // User relationship - optional, allows tasks to be assigned to specific users
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->onUpdate('cascade')
                ->onDelete('set null')
                ->comment('ID of the user assigned to this task');

            $table->timestamps();

            // Indexes for better query performance
            $table->index(['team_id', 'created_at'], 'tasks_team_created_index');
            $table->index(['user_id', 'created_at'], 'tasks_user_created_index');
            $table->index('name', 'tasks_name_index');
        });
    }

    /**
     * Reverse the migrations.
     *
     * Drops the tasks table and all associated constraints and indexes.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};

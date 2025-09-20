<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds polymorphic relationship columns to base Task and User models
     * to support modular extensions without Single Table Inheritance.
     */
    public function up(): void
    {
        // Add polymorphic columns to tasks table
        Schema::table('tasks', function (Blueprint $table) {
            $table->nullableMorphs('taskable');
        });

        // Add polymorphic columns to users table
        Schema::table('users', function (Blueprint $table) {
            $table->nullableMorphs('userable');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropMorphs('taskable');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropMorphs('userable');
        });
    }
};

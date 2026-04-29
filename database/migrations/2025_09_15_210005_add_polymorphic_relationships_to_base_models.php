<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    /**
     * Run the migrations.
     *
     * Adds polymorphic relationship columns to base Task and User models
     * to support modular extensions without Single Table Inheritance.
     */
    public function up(): void
    {
        // Add polymorphic columns to tasks table
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->nullableMorphs('taskable');
        });

        // Add polymorphic columns to users table
        Schema::table('users', static function (Blueprint $table): void {
            $table->nullableMorphs('userable');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->dropMorphs('taskable');
        });

        Schema::table('users', static function (Blueprint $table): void {
            $table->dropMorphs('userable');
        });
    }
};

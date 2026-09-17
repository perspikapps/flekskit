<?php

namespace Modules\Fiskal\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A closed fiscal period, declared per country.
 *
 * Closures of different countries may overlap; a day is read-only when it
 * falls inside at least one closure, whatever country declared it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fiskal_fiscal_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('country_id')->constrained('fiskal_countries')->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->timestamp('closed_at');

            $table->unique(['user_id', 'country_id', 'period_start']);
            $table->index(['user_id', 'period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fiskal_fiscal_closures');
    }
};

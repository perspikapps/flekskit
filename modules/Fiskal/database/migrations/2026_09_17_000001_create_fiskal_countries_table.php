<?php

namespace Modules\Fiskal\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Countries a user splits their year between.
 *
 * The `sort_order` column is load-bearing: it defines the tap cycle on the
 * calendar (Grey -> 1 -> 2 -> ... -> N -> Grey) and breaks ties in the
 * estimation engine's integer rounding.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fiskal_countries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('iso_code', 2);
            $table->string('color', 7);
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedTinyInteger('fiscal_year_start_month')->default(1);
            $table->unsignedTinyInteger('fiscal_year_start_day')->default(1);
            $table->unsignedSmallInteger('max_days_per_fiscal_year')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['user_id', 'color']);
            $table->index(['user_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fiskal_countries');
    }
};

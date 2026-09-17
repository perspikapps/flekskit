<?php

namespace Modules\Fiskal\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per user per calendar day.
 *
 * `date` is a DATE column, never a timestamp: the presence rule is "where you
 * were at 00:00 local time", so a day is a calendar label (YYYY-MM-DD), not an
 * instant that could shift across timezones. A missing row means Grey
 * (undefined), as does a row with a null `country_id` carrying a lock or
 * transport flag.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fiskal_day_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('date');
            $table->foreignId('country_id')->nullable()->constrained('fiskal_countries')->nullOnDelete();
            $table->boolean('is_locked')->default(false);
            $table->boolean('is_transport')->default(false);
            $table->uuid('transport_group_id')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'date']);
            $table->index(['user_id', 'country_id']);
            $table->index('transport_group_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fiskal_day_entries');
    }
};

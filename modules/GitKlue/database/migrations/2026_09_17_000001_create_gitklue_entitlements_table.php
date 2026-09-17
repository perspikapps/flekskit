<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the GitKlue entitlements table.
 *
 * @description One row per user holding their lifetime tier. Absence of a row
 *              means the free tier; no row is written for free users.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gitklue_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tier', 16)->default('free');
            $table->timestamp('granted_at')->nullable();
            $table->string('paddle_transaction_id')->nullable();
            $table->timestamps();

            $table->unique('user_id');
            $table->index('tier');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gitklue_entitlements');
    }
};

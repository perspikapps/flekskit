<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('adikt_impressions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('token_id')->constrained('adikt_tokens')->cascadeOnDelete();
            $table->foreignId('ad_id')->constrained('adikt_ads')->cascadeOnDelete();
            $table->string('domain');
            $table->timestamp('viewed_at')->useCurrent();
            $table->index(['token_id', 'ad_id']);
            $table->index('viewed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('adikt_impressions');
    }
};

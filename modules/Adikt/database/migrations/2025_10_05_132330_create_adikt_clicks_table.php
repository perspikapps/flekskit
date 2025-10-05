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
        Schema::create('adikt_clicks', function (Blueprint $table) {
            $table->id();
            $table->string('tracker_id');
            $table->timestamp('clicked_at')->useCurrent();
            $table->index(['tracker_id', 'clicked_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('adikt_clicks');
    }
};

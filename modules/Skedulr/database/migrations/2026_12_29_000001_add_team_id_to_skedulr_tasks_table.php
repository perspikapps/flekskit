<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nullable because existing rows have no team; they stay hidden in the panel.
     */
    public function up(): void
    {
        Schema::table('skedulr_tasks', function (Blueprint $table) {
            $table->foreignId('team_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('skedulr_tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('team_id');
        });
    }
};

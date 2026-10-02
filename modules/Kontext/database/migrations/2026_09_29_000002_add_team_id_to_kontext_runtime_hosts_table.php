<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Runtime hosts owned by a team (bring-your-own Fly.io account).
     * A null team_id is a platform host managed by admins.
     */
    public function up(): void
    {
        Schema::table('kontext_runtime_hosts', function (Blueprint $table) {
            $table->foreignId('team_id')->nullable()->after('id')->constrained('teams')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kontext_runtime_hosts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('team_id');
        });
    }
};

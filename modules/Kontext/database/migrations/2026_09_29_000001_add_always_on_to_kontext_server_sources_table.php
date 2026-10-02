<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keep at least one machine running instead of scaling to zero.
     */
    public function up(): void
    {
        Schema::table('kontext_server_sources', function (Blueprint $table) {
            $table->boolean('always_on')->default(false)->after('auto_deploy_on_release');
        });
    }

    public function down(): void
    {
        Schema::table('kontext_server_sources', function (Blueprint $table) {
            $table->dropColumn('always_on');
        });
    }
};

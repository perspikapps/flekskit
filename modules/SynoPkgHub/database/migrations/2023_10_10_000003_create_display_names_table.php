<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('synopkg_display_names', function (Blueprint $table) {
            $table->id();
            $table->foreignId('version_id')->constrained('synopkg_versions')->onDelete('cascade');
            $table->foreignId('language_id')->constrained('synopkg_languages')->onDelete('cascade');
            $table->string('display_name');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('synopkg_display_names');
    }
};

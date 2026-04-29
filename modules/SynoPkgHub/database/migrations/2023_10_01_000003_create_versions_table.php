<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('synopkg_versions', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('package_id')->constrained('synopkg_packages')->onDelete('cascade');
            $table->integer('version');
            $table->string('upstream_version');
            $table->text('changelog')->nullable();
            $table->string('report_url')->nullable();
            $table->string('distributor')->nullable();
            $table->string('distributor_url')->nullable();
            $table->string('maintainer')->nullable();
            $table->string('maintainer_url')->nullable();
            $table->string('dependencies')->nullable();
            $table->text('conf_dependencies')->nullable();
            $table->string('conflicts')->nullable();
            $table->text('conf_conflicts')->nullable();
            $table->text('conf_privilege')->nullable();
            $table->text('conf_resource')->nullable();
            $table->boolean('install_wizard')->default(false);
            $table->boolean('upgrade_wizard')->default(false);
            $table->boolean('startable')->default(false);
            $table->string('license')->nullable();
            $table->timestamp('insert_date')->useCurrent();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('synopkg_versions');
    }
};

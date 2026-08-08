<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The catalog feed was exposing synopkg_packages.package (the GitHub
     * "owner/repo" path - see PackageResource's "GitHub Path" field label)
     * as DSM's package identity, and the git release tag as DSM's package
     * version. Both are wrong: DSM tracks installed packages by the
     * `package`/`version` keys baked into the .spk's own INFO manifest,
     * which can differ from the repo path/tag. These columns hold the real
     * values, extracted from INFO once a build is downloaded; nullable so
     * existing rows fall back to the old (best-effort) values until their
     * next import. `size` is the .spk archive's byte size (download size),
     * distinct from the already-existing extract_size (installed size).
     */
    public function up(): void
    {
        Schema::table('synopkg_packages', function (Blueprint $table) {
            $table->string('spk_package')->nullable()->after('package');
        });

        Schema::table('synopkg_versions', function (Blueprint $table) {
            $table->string('spk_version')->nullable()->after('version');
        });

        Schema::table('synopkg_builds', function (Blueprint $table) {
            $table->unsignedBigInteger('size')->nullable()->after('extract_size');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('synopkg_packages', function (Blueprint $table) {
            $table->dropColumn('spk_package');
        });

        Schema::table('synopkg_versions', function (Blueprint $table) {
            $table->dropColumn('spk_version');
        });

        Schema::table('synopkg_builds', function (Blueprint $table) {
            $table->dropColumn('size');
        });
    }
};

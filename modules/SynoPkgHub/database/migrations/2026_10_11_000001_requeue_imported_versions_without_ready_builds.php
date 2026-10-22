<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The earlier backfill marked every previously non-missing version as
     * "imported", even ones that never produced a ready build (e.g. a
     * release whose .spk was never extracted). DiscoverReleases skips
     * Imported tags forever, so those versions would never be retried.
     * Demote them to "failed" so the next discovery pass re-requests them.
     */
    public function up(): void
    {
        DB::table('synopkg_versions')
            ->where('status', 'imported')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))
                ->from('synopkg_builds')
                ->whereColumn('synopkg_builds.version_id', 'synopkg_versions.id')
                ->where('synopkg_builds.status', 'ready'))
            ->update(['status' => 'failed']);
    }

    /**
     * Not reversible: the demoted rows cannot be told apart from rows that
     * were genuinely failed.
     */
    public function down(): void {}
};

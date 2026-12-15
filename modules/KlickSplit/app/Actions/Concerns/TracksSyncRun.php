<?php

namespace Modules\KlickSplit\Actions\Concerns;

use Closure;
use Modules\KlickSplit\Enums\RunStatus;
use Modules\KlickSplit\Models\SyncRun;
use Modules\KlickSplit\Support\GitMirror;
use Throwable;

/**
 * Runs a sync step while recording status, timing and the redacted git log
 * on its SyncRun.
 */
trait TracksSyncRun
{
    /**
     * @param  Closure(GitMirror): array<string, mixed>  $work  Returns the SyncRun attributes to store on success.
     *
     * @throws Throwable Re-thrown after the run is marked as failed.
     */
    protected function track(SyncRun $run, GitMirror $mirror, Closure $work): SyncRun
    {
        $run->update(['status' => RunStatus::Running, 'started_at' => now()]);

        try {
            $run->fill($work($mirror));
        } catch (Throwable $e) {
            $run->fill(['status' => RunStatus::Failed, 'log' => trim($mirror->log()."\n".$e->getMessage())]);

            throw $e;
        } finally {
            $run->fill(['finished_at' => now()]);
            $run->log ??= $mirror->log();
            $run->save();
        }

        return $run;
    }
}

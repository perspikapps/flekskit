<?php

namespace Modules\KlickSplit\Actions;

use Modules\KlickSplit\Enums\Direction;
use Modules\KlickSplit\Enums\RunStatus;
use Modules\KlickSplit\Enums\Trigger;
use Modules\KlickSplit\Jobs\RunSync;
use Modules\KlickSplit\Models\Mapping;
use Modules\KlickSplit\Models\SyncRun;

/**
 * DispatchSync Action
 *
 * Records a queued SyncRun for a mapping and dispatches the job executing it.
 */
class DispatchSync
{
    /**
     * @param  Mapping  $mapping  Mapping to synchronise.
     * @param  Direction  $direction  Direction::Split (monorepo → target) or Direction::Merge (target → monorepo).
     * @param  Trigger  $trigger  What started the run.
     * @param  string|null  $sourceRef  Source ref to fetch (e.g. refs/heads/main, refs/tags/v1.0.0); defaults to the source branch.
     * @param  string|null  $sourceSha  Exact source commit, when known from a webhook.
     */
    public function handle(
        Mapping $mapping,
        Direction $direction,
        Trigger $trigger,
        ?string $sourceRef = null,
        ?string $sourceSha = null,
    ): SyncRun {
        if ($direction === Direction::Both) {
            throw new \InvalidArgumentException('A sync run goes one way: split or merge.');
        }

        $run = SyncRun::create([
            'mapping_id' => $mapping->id,
            'direction' => $direction,
            'trigger' => $trigger,
            'status' => RunStatus::Queued,
            'source_ref' => $sourceRef,
            'source_sha' => $sourceSha,
        ]);

        RunSync::dispatch($run->id, $mapping->monorepo_id);

        return $run;
    }
}

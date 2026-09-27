<?php

namespace Modules\KlickSplit\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Modules\KlickSplit\Actions\MergeBackTarget;
use Modules\KlickSplit\Actions\SplitSubtree;
use Modules\KlickSplit\Enums\Direction;
use Modules\KlickSplit\Models\SyncRun;

/**
 * Executes a queued SyncRun. Runs of the same monorepo never overlap, since
 * they share its git mirror.
 */
class RunSync implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $syncRunId, public int $monorepoId)
    {
        $this->onQueue(config('klicksplit.queue'));
    }

    public function timeout(): int
    {
        return (int) config('klicksplit.timeout') + 60;
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping("klicksplit:monorepo:{$this->monorepoId}"))
                ->releaseAfter(30)
                ->expireAfter($this->timeout()),
        ];
    }

    public function handle(): void
    {
        $run = SyncRun::find($this->syncRunId);

        if (! $run) {
            return;
        }

        $run->direction === Direction::Split
            ? app(SplitSubtree::class)->handle($run)
            : app(MergeBackTarget::class)->handle($run);
    }
}

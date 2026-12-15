<?php

namespace Modules\KlickSplit\Listeners;

use Illuminate\Database\Eloquent\Builder;
use Modules\KlickSplit\Actions\DispatchSync;
use Modules\KlickSplit\Enums\Direction;
use Modules\KlickSplit\Enums\Trigger;
use Modules\KlickSplit\Models\Mapping;
use Perspikapps\LaravelGithubApp\Events\GithubPullRequestEvent;

/**
 * Merges a target repository back into its monorepo when a pull request is
 * merged into the mapped target branch. Pull requests opened by KlickSplit
 * itself (head branch `klicksplit/*`) are ignored to avoid sync loops.
 */
class HandlePullRequest
{
    public function handle(GithubPullRequestEvent $event): void
    {
        $pullRequest = $event->payload['pull_request'] ?? [];
        $fullName = $event->payload['repository']['full_name'] ?? null;
        $base = $pullRequest['base']['ref'] ?? null;

        if ($event->action !== 'closed'
            || ! ($pullRequest['merged'] ?? false)
            || ! $fullName
            || ! $base
            || str_starts_with((string) ($pullRequest['head']['ref'] ?? ''), config('klicksplit.branch_prefix'))) {
            return;
        }

        Mapping::query()
            ->where('enabled', true)
            ->where('target_branch', $base)
            ->whereIn('direction', [Direction::Merge, Direction::Both])
            ->whereHas('targetRepository', fn (Builder $query) => $query->where('full_name', $fullName))
            ->whereHas('monorepo', fn (Builder $query) => $query->where('enabled', true)->where('auto_merge_back', true))
            ->get()
            ->each(fn (Mapping $mapping) => app(DispatchSync::class)->handle(
                $mapping,
                Direction::Merge,
                Trigger::PullRequestMerged,
                "refs/heads/{$base}",
                $pullRequest['merge_commit_sha'] ?? null,
            ));
    }
}

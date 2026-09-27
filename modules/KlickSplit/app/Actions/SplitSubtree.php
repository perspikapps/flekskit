<?php

namespace Modules\KlickSplit\Actions;

use Modules\KlickSplit\Actions\Concerns\TracksSyncRun;
use Modules\KlickSplit\Enums\RunStatus;
use Modules\KlickSplit\Enums\Trigger;
use Modules\KlickSplit\Models\SyncRun;
use Modules\KlickSplit\Support\GitMirror;
use RuntimeException;

/**
 * SplitSubtree Action
 *
 * Publishes a monorepo sub-directory to its target repository.
 *
 * The directory content at the source commit becomes one snapshot commit on
 * top of the target branch (paths matching the mapping's exclude patterns are
 * kept as they are in the target), so the target history stays linear and a
 * pull request can always be opened against it:
 * - branch push: the commit goes to `klicksplit/sync` with an open/updated PR;
 * - tag push: the commit (or the unchanged target head) is tagged on the target;
 * - empty target: the commit initialises the target branch directly.
 * A run whose content equals the target branch ends as a no-op.
 */
class SplitSubtree
{
    use TracksSyncRun;

    /**
     * @param  SyncRun  $run  A queued split run.
     */
    public function handle(SyncRun $run): SyncRun
    {
        $mapping = $run->mapping;
        $monorepo = $mapping->monorepo;
        $source = $monorepo->repository;
        $target = $mapping->targetRepository;

        return $this->track($run, GitMirror::for($monorepo), function (GitMirror $git) use ($run, $mapping, $monorepo, $source, $target) {
            $sourceRef = $run->source_ref ?: "refs/heads/{$monorepo->branch}";

            if (! $git->fetch($source, $sourceRef, 'refs/klicksplit/source')) {
                throw new RuntimeException("{$source->full_name} has no ref {$sourceRef}");
            }

            $sourceSha = ($run->source_sha ? $git->resolve($run->source_sha) : null)
                ?? $git->resolve('refs/klicksplit/source');

            $targetRef = "refs/klicksplit/targets/{$mapping->id}";
            $base = $git->fetch($target, "refs/heads/{$mapping->target_branch}", $targetRef)
                ? $git->resolve($targetRef)
                : null;

            $commit = $git->snapshot(
                $sourceSha,
                $mapping->path,
                $base,
                '',
                $mapping->exclude_paths ?? [],
                "sync: import from monorepo {$source->full_name}\n\n"
                ."Directory {$mapping->path} at {$sourceRef}.\n\n"
                .config('klicksplit.trailer').": {$source->full_name}@{$sourceSha}",
            );

            $attributes = ['source_sha' => $sourceSha, 'result_sha' => $commit ?? $base];
            $mapping->update(['last_split_sha' => $sourceSha]);

            if ($run->trigger === Trigger::Tag) {
                $git->push($target, $commit ?? $base, $sourceRef);

                return $attributes + ['status' => RunStatus::Succeeded];
            }

            if ($commit === null) {
                return $attributes + ['status' => RunStatus::Noop];
            }

            if ($base === null) {
                $git->push($target, $commit, "refs/heads/{$mapping->target_branch}");

                return $attributes + ['status' => RunStatus::Succeeded];
            }

            $branch = config('klicksplit.branch_prefix').'sync';
            $git->push($target, $commit, "refs/heads/{$branch}");

            return $attributes + [
                'status' => RunStatus::Succeeded,
                'pull_request_url' => app(OpenPullRequest::class)->handle(
                    $target,
                    $branch,
                    $mapping->target_branch,
                    "sync: import from monorepo {$source->full_name}",
                    "### Automated sync from monorepo [{$source->full_name}](https://github.com/{$source->full_name})\n\n"
                    ."* from directory `{$mapping->path}` at `{$sourceRef}`\n"
                    ."* at commit {$source->full_name}@{$sourceSha}\n",
                ),
            ];
        });
    }
}

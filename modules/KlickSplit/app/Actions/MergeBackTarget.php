<?php

namespace Modules\KlickSplit\Actions;

use Modules\KlickSplit\Actions\Concerns\TracksSyncRun;
use Modules\KlickSplit\Enums\RunStatus;
use Modules\KlickSplit\Models\SyncRun;
use Modules\KlickSplit\Support\GitMirror;
use RuntimeException;

/**
 * MergeBackTarget Action
 *
 * Brings a target repository's branch content back into its monorepo
 * sub-directory as one snapshot commit on top of the monorepo branch, pushed
 * to `klicksplit/merge-{target}` with an open/updated pull request. Paths
 * matching the mapping's exclude patterns (default `.*`) are not imported and
 * stay as they are in the monorepo. Unchanged content ends as a no-op.
 */
class MergeBackTarget
{
    use TracksSyncRun;

    /**
     * @param  SyncRun  $run  A queued merge run.
     */
    public function handle(SyncRun $run): SyncRun
    {
        $mapping = $run->mapping;
        $monorepo = $mapping->monorepo;
        $source = $mapping->targetRepository;
        $destination = $monorepo->repository;

        return $this->track($run, GitMirror::for($monorepo), function (GitMirror $git) use ($run, $mapping, $monorepo, $source, $destination) {
            $sourceRef = $run->source_ref ?: "refs/heads/{$mapping->target_branch}";
            $targetRef = "refs/klicksplit/targets/{$mapping->id}";

            if (! $git->fetch($source, $sourceRef, $targetRef)) {
                throw new RuntimeException("{$source->full_name} has no ref {$sourceRef}");
            }

            $sourceSha = ($run->source_sha ? $git->resolve($run->source_sha) : null) ?? $git->resolve($targetRef);

            if (! $git->fetch($destination, "refs/heads/{$monorepo->branch}", 'refs/klicksplit/source')) {
                throw new RuntimeException("{$destination->full_name} has no branch {$monorepo->branch}");
            }

            $base = $git->resolve('refs/klicksplit/source');

            $commit = $git->snapshot(
                $sourceSha,
                '',
                $base,
                $mapping->path,
                $mapping->exclude_paths ?? [],
                "sync: merge back from {$source->full_name}\n\n"
                ."Into {$mapping->path} from {$sourceRef}.\n\n"
                .config('klicksplit.trailer').": {$source->full_name}@{$sourceSha}",
            );

            $attributes = ['source_sha' => $sourceSha, 'result_sha' => $commit ?? $base];
            $mapping->update(['last_merged_sha' => $sourceSha]);

            if ($commit === null) {
                return $attributes + ['status' => RunStatus::Noop];
            }

            $branch = config('klicksplit.branch_prefix').'merge-'.$source->name;
            $git->push($destination, $commit, "refs/heads/{$branch}");

            return $attributes + [
                'status' => RunStatus::Succeeded,
                'pull_request_url' => app(OpenPullRequest::class)->handle(
                    $destination,
                    $branch,
                    $monorepo->branch,
                    "sync: merge back from {$source->full_name}",
                    "### Automated merge back from [{$source->full_name}](https://github.com/{$source->full_name})\n\n"
                    ."* into directory `{$mapping->path}`\n"
                    ."* from `{$sourceRef}` at commit {$source->full_name}@{$sourceSha}\n",
                ),
            ];
        });
    }
}

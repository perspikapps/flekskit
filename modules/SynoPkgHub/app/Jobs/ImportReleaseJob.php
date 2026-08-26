<?php

namespace Modules\SynoPkgHub\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\SynoPkgHub\Actions\ImportRelease;

/**
 * ImportReleaseJob
 *
 * Queued job that delegates to the ImportRelease action - the single
 * writer of Package/Version/Build for a release tag. Always dispatched
 * through RequestReleaseImport, never directly, so the watch/prerelease
 * gates it enforces can't be bypassed by accident.
 */
class ImportReleaseJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param  int  $repositoryId  The declared PackageGitRepository to import into
     * @param  string  $releaseTag  The GitHub release tag to import
     * @param  string  $triggeredBy  Trigger source (webhook|manual|command)
     * @param  array<string, mixed>|null  $releasePayload  The GitHub release
     *                                                     payload, when already known (e.g. from a webhook) - avoids a
     *                                                     redundant GitHub API call when the caller already has it.
     */
    public function __construct(
        public readonly int $repositoryId,
        public readonly string $releaseTag,
        public readonly string $triggeredBy = 'webhook',
        public readonly ?array $releasePayload = null,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        (new ImportRelease)->handle(
            $this->repositoryId,
            $this->releaseTag,
            $this->triggeredBy,
            $this->releasePayload,
        );
    }
}

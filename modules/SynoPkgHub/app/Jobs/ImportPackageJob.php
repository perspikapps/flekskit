<?php

namespace Modules\SynoPkgHub\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\SynoPkgHub\Actions\ImportPackage;

/**
 * ImportPackageJob
 *
 * Queued job that delegates to the ImportPackage action.
 * Dispatched by the webhook listener and the "Sync Now" Filament action.
 *
 * @package Modules\SynoPkgHub\Jobs
 */
class ImportPackageJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @param  int     $teamId         The team this import is scoped to
     * @param  string  $releaseTag     The GitHub release tag to import
     * @param  string  $repositoryUrl  Full GitHub URL or owner/repo path
     * @param  string  $triggeredBy    Trigger source (webhook|manual|command)
     */
    public function __construct(
        public readonly int $teamId,
        public readonly string $releaseTag,
        public readonly string $repositoryUrl,
        public readonly string $triggeredBy = 'webhook'
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        (new ImportPackage)->handle(
            $this->repositoryUrl,
            $this->releaseTag,
            $this->teamId,
            $this->triggeredBy
        );
    }
}

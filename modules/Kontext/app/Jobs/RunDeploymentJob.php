<?php

namespace Modules\Kontext\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Kontext\Actions\Runtime\RunDeploymentPipeline;
use Modules\Kontext\Models\Deployment;

/**
 * Runs the build / start / probe pipeline of one deployment in the background.
 */
class RunDeploymentJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(public int $deploymentId)
    {
        $this->onQueue(config('kontext.runtime.queue', 'default'));
    }

    public function handle(): void
    {
        $deployment = Deployment::with(['server', 'host'])->find($this->deploymentId);

        if ($deployment) {
            (new RunDeploymentPipeline)->handle($deployment);
        }
    }
}

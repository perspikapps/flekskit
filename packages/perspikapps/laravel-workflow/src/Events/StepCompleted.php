<?php

namespace Perspikapps\LaravelWorkflow\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Perspikapps\LaravelWorkflow\Models\WorkflowRunStep;

class StepCompleted implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public WorkflowRunStep $step) {}
}

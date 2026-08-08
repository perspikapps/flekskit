<?php

namespace Deployer {
    if (! class_exists(__NAMESPACE__.'\\TaskStub')) {
        class TaskStub
        {
            public function hidden(): self
            {
                return $this;
            }
        }
    }

    if (! function_exists(__NAMESPACE__.'\\desc')) {
        function desc(string $description): void {}
    }

    if (! function_exists(__NAMESPACE__.'\\task')) {
        function task(string $name, callable $callback): TaskStub
        {
            return new TaskStub;
        }
    }

    if (! function_exists(__NAMESPACE__.'\\before')) {
        function before(string $task, string $do): void {}
    }
}

namespace {
    require_once __DIR__.'/../../src/tasks/deploy/deploy_plan_verify.php';

    it('produces a deterministic hash for the same ordered task list', function () {
        $tasks = ['deploy:info', 'deploy:setup', 'deploy:lock'];

        expect(\Deployer\hashExecutionPlan($tasks))->toBe(\Deployer\hashExecutionPlan($tasks));
    });

    it('produces a different hash when the task order changes', function () {
        $ordered = ['deploy:info', 'deploy:setup', 'deploy:lock'];
        $reordered = ['deploy:setup', 'deploy:info', 'deploy:lock'];

        expect(\Deployer\hashExecutionPlan($ordered))->not->toBe(\Deployer\hashExecutionPlan($reordered));
    });

    it('produces a different hash when a task is added or removed', function () {
        $withoutExtra = ['deploy:info', 'deploy:setup', 'deploy:lock'];
        $withExtra = ['deploy:info', 'deploy:setup', 'deploy:lock', 'deploy:plan_verify'];

        expect(\Deployer\hashExecutionPlan($withoutExtra))->not->toBe(\Deployer\hashExecutionPlan($withExtra));
    });

    it('returns a sha256 hex digest', function () {
        expect(\Deployer\hashExecutionPlan(['deploy:lock']))->toMatch('/^[0-9a-f]{64}$/');
    });
}

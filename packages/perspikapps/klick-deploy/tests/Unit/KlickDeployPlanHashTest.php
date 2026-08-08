<?php

namespace {
    require_once __DIR__.'/../../src/tasks/helpers.php';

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
        $withExtra = ['deploy:info', 'deploy:setup', 'deploy:lock', 'before:deploy:lock'];

        expect(\Deployer\hashExecutionPlan($withoutExtra))->not->toBe(\Deployer\hashExecutionPlan($withExtra));
    });

    it('returns a sha256 hex digest', function () {
        expect(\Deployer\hashExecutionPlan(['deploy:lock']))->toMatch('/^[0-9a-f]{64}$/');
    });
}

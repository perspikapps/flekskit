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

    if (! function_exists(__NAMESPACE__.'\\task')) {
        function task(string $name, callable $callback): TaskStub
        {
            return new TaskStub;
        }
    }

    if (! function_exists(__NAMESPACE__.'\\after')) {
        function after(string $task, string $do): void {}
    }
}

namespace {
    require_once __DIR__.'/../../src/tasks/deploy/deploy_url.php';

    it('builds a machine-parseable marker line with the deployed URL', function () {
        expect(\Deployer\deployUrlMarker('taskadabra.perspikapps.fr'))
            ->toBe('##KLICK_DEPLOY_URL##https://taskadabra.perspikapps.fr');
    });
}

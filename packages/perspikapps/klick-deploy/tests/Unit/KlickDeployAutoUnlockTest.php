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
            $GLOBALS['__klick_deploy_auto_unlock_callback'] = $callback;

            return new TaskStub;
        }
    }

    if (! function_exists(__NAMESPACE__.'\\after')) {
        function after(string $task, string $do): void {}
    }

    if (! function_exists(__NAMESPACE__.'\\isUnstable')) {
        function isUnstable(): bool
        {
            return $GLOBALS['__klick_deploy_test_is_unstable'] ?? false;
        }
    }

    if (! function_exists(__NAMESPACE__.'\\warning')) {
        function warning(string $message): void
        {
            $GLOBALS['__klick_deploy_test_warnings'][] = $message;
        }
    }

    if (! function_exists(__NAMESPACE__.'\\invoke')) {
        function invoke(string $task): void
        {
            $GLOBALS['__klick_deploy_test_invoked'][] = $task;
        }
    }
}

namespace {
    require_once __DIR__.'/../../src/tasks/deploy/deploy_auto_unlock.php';

    beforeEach(function () {
        $GLOBALS['__klick_deploy_test_is_unstable'] = false;
        $GLOBALS['__klick_deploy_test_warnings'] = [];
        $GLOBALS['__klick_deploy_test_invoked'] = [];
    });

    it('force-unlocks after a failed deploy on unstable environments', function () {
        $GLOBALS['__klick_deploy_test_is_unstable'] = true;

        ($GLOBALS['__klick_deploy_auto_unlock_callback'])();

        expect($GLOBALS['__klick_deploy_test_invoked'])->toBe(['deploy:unlock']);
        expect($GLOBALS['__klick_deploy_test_warnings'])->toHaveCount(1);
    });

    it('does nothing on stable environments', function () {
        $GLOBALS['__klick_deploy_test_is_unstable'] = false;

        ($GLOBALS['__klick_deploy_auto_unlock_callback'])();

        expect($GLOBALS['__klick_deploy_test_invoked'])->toBe([]);
        expect($GLOBALS['__klick_deploy_test_warnings'])->toBe([]);
    });
}

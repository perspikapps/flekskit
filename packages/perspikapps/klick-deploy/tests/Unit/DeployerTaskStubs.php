<?php

/**
 * Shared stand-ins for the subset of Deployer's global functions the
 * klick-deploy task files call at require-time (desc/task/before/after/set)
 * or from within a task closure (currentHost/warning/invoke), so those
 * files' non-Deployer-runtime logic can be exercised without a real `dep`
 * run.
 *
 * Every klick-deploy task test should require this file instead of
 * declaring its own copies: declaring the same function name in more than
 * one test file is a "Cannot redeclare function" fatal error waiting to
 * happen the moment both files load in the same PHPUnit/Pest process.
 *
 * Deliberately does not stub isUnstable(): that one is real klick-deploy
 * code (src/tasks/helpers.php), not a Deployer core function, so it must
 * stay the genuine implementation everywhere. Tests that need to control
 * its result should stub currentHost() instead (see
 * KlickDeployAutoUnlockTest).
 */

namespace Deployer {
    if (! class_exists(__NAMESPACE__.'\\TaskStub')) {
        class TaskStub
        {
            public function __call(string $name, array $arguments): self
            {
                return $this;
            }
        }
    }

    if (! function_exists(__NAMESPACE__.'\\desc')) {
        function desc(string $description): void {}
    }

    if (! function_exists(__NAMESPACE__.'\\set')) {
        // Real Deployer's set()/get() form a simple key-value config store
        // (values can be closures, resolved lazily on get() - not needed by
        // any current test, so this stub keeps only the plain-value case).
        function set(string $name, $value): void
        {
            $GLOBALS['__deployer_test_config'][$name] = $value;
        }
    }

    if (! function_exists(__NAMESPACE__.'\\get')) {
        function get(string $name, $default = null)
        {
            return $GLOBALS['__deployer_test_config'][$name] ?? $default;
        }
    }

    if (! function_exists(__NAMESPACE__.'\\option')) {
        function option(...$arguments): void {}
    }

    if (! function_exists(__NAMESPACE__.'\\info')) {
        function info(string $message): void
        {
            $GLOBALS['__deployer_test_info'][] = $message;
        }
    }

    if (! function_exists(__NAMESPACE__.'\\input')) {
        function input(): object
        {
            return new class
            {
                public function getOption(string $name)
                {
                    return $GLOBALS['__deployer_test_options'][$name] ?? null;
                }

                public function hasOption(string $name): bool
                {
                    return array_key_exists($name, $GLOBALS['__deployer_test_options'] ?? []);
                }
            };
        }
    }

    if (! function_exists(__NAMESPACE__.'\\run')) {
        // Tests configure $GLOBALS['__deployer_test_run_handler'] = fn (string $command): string
        // to fake remote command output (e.g. a marker file's contents); every
        // invocation is recorded regardless, so tests can assert on the exact
        // commands a task issued.
        function run(string $command, ...$rest): string
        {
            $GLOBALS['__deployer_test_run_calls'][] = $command;

            $handler = $GLOBALS['__deployer_test_run_handler'] ?? null;

            return $handler ? $handler($command) : '';
        }
    }

    if (! function_exists(__NAMESPACE__.'\\task')) {
        function task(string $name, callable $callback): TaskStub
        {
            $GLOBALS['__deployer_test_tasks'][$name] = $callback;

            return new TaskStub;
        }
    }

    if (! function_exists(__NAMESPACE__.'\\before')) {
        function before(string $task, string $do): void {}
    }

    if (! function_exists(__NAMESPACE__.'\\after')) {
        function after(string $task, string $do): void {}
    }

    if (! function_exists(__NAMESPACE__.'\\currentHost')) {
        function currentHost(): object
        {
            return new class
            {
                public function getLabels(): array
                {
                    return $GLOBALS['__deployer_test_host_labels'] ?? [];
                }

                public function get(string $name, $default = null)
                {
                    return $GLOBALS['__deployer_test_host_config'][$name] ?? $default;
                }
            };
        }
    }

    if (! function_exists(__NAMESPACE__.'\\warning')) {
        function warning(string $message): void
        {
            $GLOBALS['__deployer_test_warnings'][] = $message;
        }
    }

    if (! function_exists(__NAMESPACE__.'\\invoke')) {
        function invoke(string $task): void
        {
            $GLOBALS['__deployer_test_invoked'][] = $task;
        }
    }
}

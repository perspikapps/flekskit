<?php

/**
 * Shared real-but-minimal Deployer bootstrap for klick-deploy task tests.
 *
 * Deployer v8 Composer-autoloads its global functions (desc/set/task/before/
 * after/currentHost/warning/invoke, ...) unconditionally via src/functions.php,
 * so by the time any test file runs they already exist - there is no window
 * left for a `function_exists()`-guarded stub to shadow them. Task files that
 * call these at require-time (every klick-deploy task file does, via
 * top-level task()/before()/after() calls) need a real, initialized
 * `Deployer` instance and a pushed `Context` to avoid Deployer's own
 * "Deployer is not initialized." RuntimeException - so this bootstraps the
 * minimal real objects instead of faking the functions, mirroring the setup
 * Deployer's own test suite uses (see deployer/deployer tests/src/FunctionsTest.php).
 *
 * Every klick-deploy task test should require this file instead of setting
 * up its own Deployer/Context: constructing more than one `Deployer` in the
 * same process trips its own internal state, and `require_once` already
 * guarantees this bootstrap only runs once regardless of how many test files
 * pull it in.
 *
 * Deliberately does not stub isUnstable(): that one is real klick-deploy
 * code (src/tasks/helpers.php), not a Deployer core function, so it must
 * stay the genuine implementation everywhere. Tests that need to control its
 * result should use deployerTestSetHostLabels() (see KlickDeployAutoUnlockTest).
 */

namespace Deployer {

    use Deployer\Host\Host;
    use Deployer\Task\Context;
    use Symfony\Component\Console\Application;
    use Symfony\Component\Console\Input\ArrayInput;
    use Symfony\Component\Console\Output\BufferedOutput;

    $__deployerTest = new Deployer(new Application);
    $__deployerTest['input'] = new ArrayInput([]);
    $__deployerTest['output'] = new BufferedOutput;

    Context::push(new Context(new Host('test')));

    // Deployer core tasks klick-deploy hooks into via before()/after() at
    // require-time. before()/after($task, ...) resolve $task through
    // task($task) with no body, i.e. a plain lookup - it throws if the task
    // isn't registered yet, and these core tasks normally come from
    // Deployer's own recipe/*.php (never required here). No-op stand-ins are
    // enough since these tests only exercise the klick-deploy closures, not
    // the real recipes.
    foreach (['deploy:failed', 'deploy:lock', 'deploy:update_code', 'deploy:symlink', 'deploy:env', 'deploy:info', 'deploy:release', 'deploy:writable'] as $coreTask) {
        task($coreTask, function () {});
    }

    /**
     * Replaces the current test host's labels (e.g. ['env' => 'unstable']),
     * consumed by real currentHost()/isUnstable() calls in task closures.
     */
    function deployerTestSetHostLabels(array $labels): void
    {
        Context::get()->getHost()->setLabels($labels);
    }

    /**
     * Drains and returns everything written via warning()/writeln() since
     * the last call (BufferedOutput::fetch() empties its own buffer).
     */
    function deployerTestFetchOutput(): string
    {
        return Deployer::get()->output->fetch();
    }
}

<?php

namespace {
    require_once __DIR__.'/../../src/tasks/helpers.php';

    it('treats unstable and suffixed unstable labels as unstable', function (string $env, bool $expected) {
        expect(\Deployer\isUnstableEnv($env))->toBe($expected);
    })->with([
        ['unstable', true],
        ['unstable-fr', true],
        ['production', false],
        ['production-fr', false],
        ['staging-fr', false],
        ['unstableish', false],
    ]);
}

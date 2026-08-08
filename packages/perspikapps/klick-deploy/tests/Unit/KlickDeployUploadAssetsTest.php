<?php

namespace Deployer {
    if (! function_exists(__NAMESPACE__.'\\set')) {
        function set(string $name, $value): void {}
    }

    if (! function_exists(__NAMESPACE__.'\\desc')) {
        function desc(string $description): void {}
    }

    if (! function_exists(__NAMESPACE__.'\\task')) {
        function task(string $name, callable $callback) {}
    }

    if (! function_exists(__NAMESPACE__.'\\after')) {
        function after(string $task, string $do): void {}
    }
}

namespace {
    require_once __DIR__.'/../../src/tasks/deploy/deploy_upload_assets.php';

    it('allows uploading when the local and remote trees are aligned', function () {
        \Deployer\assertTreeAligned('abc123', 'abc123', 'main');

        expect(true)->toBeTrue();
    });

    it('refuses to upload when the local and remote trees differ', function () {
        expect(fn () => \Deployer\assertTreeAligned('abc123', 'def456', 'main'))
            ->toThrow(\Exception::class, 'Tree mismatch, cannot upload locally built assets!');
    });
}

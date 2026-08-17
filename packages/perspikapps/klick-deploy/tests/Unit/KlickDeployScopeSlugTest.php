<?php

namespace {
    require_once __DIR__.'/../../src/tasks/helpers.php';

    it('derives a deterministic, bounded slug from a scope value', function () {
        $first = \Deployer\scopeSlug('feature/foo-bar');
        $second = \Deployer\scopeSlug('feature/foo-bar');

        expect($first)->toBe($second);
        expect($first)->toMatch('/^[a-z0-9-]+$/');
        expect(strlen($first))->toBeLessThanOrEqual(17); // 10 char label + '-' + 6 char hash
    });

    it('produces different slugs for different scope values that truncate to the same label', function () {
        $a = \Deployer\scopeSlug('feature-foo-one');
        $b = \Deployer\scopeSlug('feature-foo-two');

        expect($a)->not->toBe($b);
    });

    it('sanitizes non alphanumeric characters', function () {
        expect(\Deployer\scopeSlug('PR-123'))->toStartWith('pr-123-');
        expect(\Deployer\scopeSlug('fix/JIRA_42!!'))->toStartWith('fix-jira-4');
    });

    it('throws when the scope value has no alphanumeric characters', function () {
        expect(fn () => \Deployer\scopeSlug('___'))
            ->toThrow(\RuntimeException::class, 'Cannot derive a preview scope slug');
    });

    it('respects a custom max label length', function () {
        $slug = \Deployer\scopeSlug('feature-a-very-long-branch-name', 4);

        expect($slug)->toStartWith('feat-');
    });

    it('rejects a non-positive max label length', function () {
        expect(fn () => \Deployer\scopeSlug('feature/foo', 0))
            ->toThrow(\RuntimeException::class, 'maxLabelLength must be at least 1');

        expect(fn () => \Deployer\scopeSlug('feature/foo', -1))
            ->toThrow(\RuntimeException::class, 'maxLabelLength must be at least 1');
    });
}

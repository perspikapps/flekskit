<?php

namespace Deployer;

use RuntimeException;
use Symfony\Component\Console\Input\InputOption;

// -----------------------------------------------------------------------------
// @file deploy_scope.php
// @desc Isolated preview deployment scoping (--scope). Host-type-agnostic:
//       rewrites alias/deploy_path/database the same way regardless of which
//       provisioning tasks (cPanel or otherwise) act on those values
//       afterwards. Nothing in this file is cPanel-specific or select()s on
//       a host type - it's a loosely coupled feature any host can opt into
//       simply by being labelled env=unstable. The value driving a scope is
//       typically a branch name, but it's just an opaque identifier as far
//       as this file is concerned - hence "scope", not "branch scope".
// -----------------------------------------------------------------------------

option(
    'scope',
    null,
    InputOption::VALUE_OPTIONAL,
    "Identifier for an isolated preview deployment (typically a branch name). When set, the host's alias, deploy_path, and database name are all suffixed with a short, deterministic slug derived from this value, so concurrent scopes deployed against the same host template never collide. Leave empty for a normal (non-preview) deployment."
);

// DNS restricts a single label (the part between dots) to 63 characters.
// The scoped alias's label is "{subDomain}-{slug}", so that combination -
// not the full FQDN, which also carries the root domain - is what must stay
// under the limit.
const SCOPE_MAX_LABEL_LENGTH = 63;

/**
 * Rewrites alias/deploy_path for an isolated preview deployment scope.
 *
 * The host's alias must be configured as a subdomain (e.g. `app-alpha.example.com`)
 * so a sibling subdomain label can be derived for the preview (e.g.
 * `app-alpha-feature-fo-1a2b3c.example.com`). This keeps the result a single,
 * flat DNS label instead of a nested subdomain, which cPanel's SubDomain API
 * does not reliably support - a naming constraint, not a cPanel dependency:
 * this function only ever rewrites `alias`/`deploy_path` config values.
 *
 * Guarded against:
 * - being applied to anything but an unstable host (a preview must never
 *   silently rewrite a production/staging host's alias/deploy_path/database);
 * - producing a DNS label over 63 characters (provisioning would otherwise
 *   fail deep inside a downstream task with a much less clear error, or
 *   silently truncate on lenient builds);
 * - being re-applied on top of an already-scoped host in the same process
 *   (idempotent no-op for the same scope value, hard failure for a different
 *   one - either way it never compounds the suffix a second time).
 *
 * @return string|null The derived scope slug, or null when $scope is empty
 *                     (i.e. this is a normal, non-preview deployment and the
 *                     host is used exactly as configured).
 *
 * @throws RuntimeException If the host isn't labelled unstable, the alias
 *                          isn't a subdomain, the resulting DNS label would
 *                          exceed 63 characters, or this scope is being
 *                          re-applied on top of a different one already set.
 */
function applyScopeOverrides(?string $scope): ?string
{
    $scope = trim((string) $scope);

    if ($scope === '') {
        return null;
    }

    $slug = scopeSlug($scope);

    $existingSlug = get('scope', null);
    if ($existingSlug !== null) {
        if ($existingSlug === $slug) {
            // Already applied for this exact scope - safe no-op instead of
            // compounding the suffix a second time onto get('alias').
            return $existingSlug;
        }

        throw new RuntimeException("deploy:scope has already been applied with slug [{$existingSlug}]; refusing to re-apply with a different slug [{$slug}], which would corrupt the alias/deploy_path.");
    }

    if (! isUnstable()) {
        $env = currentHost()->getLabels()['env'] ?? 'production';

        throw new RuntimeException("Refusing to apply preview scope [{$scope}] to host [".get('alias')."]: its env label [{$env}] is not unstable. --scope must never be used against a non-preview (production/staging) host.");
    }

    $alias = get('alias');
    $rootDomain = getRootDomain($alias);
    $subDomain = getSubDomain($alias);

    if (empty($subDomain)) {
        throw new RuntimeException("Cannot derive a preview scope alias for [{$alias}]: it is not configured as a subdomain (e.g. app-alpha.example.com).");
    }

    $scopedLabel = $subDomain.'-'.$slug;

    if (strlen($scopedLabel) > SCOPE_MAX_LABEL_LENGTH) {
        throw new RuntimeException("Generated preview subdomain label [{$scopedLabel}] exceeds DNS's ".SCOPE_MAX_LABEL_LENGTH.'-character limit. Shorten the host alias or the scope value.');
    }

    $scopedAlias = $scopedLabel.'.'.$rootDomain;
    $scopedPath = rtrim((string) get('deploy_path'), '/').'-'.$slug;

    info('Preview scope <fg=bright-magenta>'.$scope.'</> → alias <fg=bright-cyan>'.$scopedAlias.'</>, path <fg=bright-cyan>'.$scopedPath.'</>');

    set('alias', $scopedAlias);
    set('deploy_path', $scopedPath);
    set('scope', $slug);
    set('scope_source', $scope);

    return $slug;
}

desc('Derive an isolated alias/deploy_path/database name for a preview deployment scope');
task('deploy:scope', function () {
    applyScopeOverrides(input()->getOption('scope'));
});

// Must run before deploy:info, the very first task in the `deploy` chain, so
// every later task — provisioning, env vars, crontab — sees the scoped
// alias/deploy_path rather than the host's literal configuration.
before('deploy:info', 'deploy:scope');

/**
 * Returns the path of the ownership marker used by deploy:scope_guard /
 * deploy:scope_release to claim/release a preview scope slug.
 *
 * Lives one level above {{deploy_path}} so it survives deploy:release's own
 * directory churn (releases/, current symlink, ...) for the lifetime of the
 * scope, and is shared by both the guard (claim) and release (unclaim) tasks
 * below so they can never drift on where the marker actually lives.
 */
function scopeOwnershipMarker(string $slug): string
{
    return '{{deploy_path}}/../.preview-scope-'.$slug;
}

/**
 * Guards against two different scope values silently colliding on the same
 * derived slug (scopeSlug() is collision-resistant, not collision-free).
 * Claims the scope the same way a lock claims exclusive access: writes/checks
 * a small ownership marker recording the raw scope value that first claimed
 * it. If a later deploy under the same slug carries a different raw scope
 * value, that's a real collision - refuse instead of silently reusing (and
 * corrupting) the other scope's live preview.
 *
 * Runs after deploy:release, once {{deploy_path}} exists remotely - on a
 * brand-new preview, deploy_path's parent directory isn't provisioned until
 * a downstream task (e.g. subdomain creation) runs at that same point in the
 * pipeline, so this can't run any earlier than deploy:release without
 * failing to write the marker at all.
 */
desc('Guard against two different scopes colliding on the same preview slug');
task('deploy:scope_guard', function () {
    $slug = get('scope', null);

    if ($slug === null) {
        return; // Not a scoped (preview) deployment - nothing to guard.
    }

    $source = get('scope_source');
    $marker = scopeOwnershipMarker($slug);

    $existing = trim(run("cat {$marker} 2>/dev/null || true"));

    if ($existing !== '' && $existing !== $source) {
        throw new RuntimeException("Preview scope slug [{$slug}] is already owned by [{$existing}], not [{$source}]. Refusing to reuse its alias/deploy_path/database - this would silently collide two unrelated scopes' previews. If [{$existing}] is stale, tear it down first.");
    }

    run("printf '%s' ".escapeshellarg($source)." > {$marker}");
});

after('deploy:release', 'deploy:scope_guard');

/**
 * Releases the ownership marker claimed by deploy:scope_guard, so the scope
 * slug can be legitimately reused by a future deploy of the same (or a
 * colliding) scope value without tripping a false collision.
 *
 * Deliberately not hooked to Deployer's own deploy:unlock - that fires at
 * the end of every *successful* deploy too (to release deploy:lock for the
 * next one), which would immediately erase a scope's ownership marker the
 * moment its first deploy finished. This is only ever meant to run as part
 * of an explicit teardown, so callers (e.g. deploy:teardown) invoke it
 * directly instead.
 */
desc('Release the ownership marker for a preview deployment scope (teardown only)');
task('deploy:scope_release', function () {
    $slug = get('scope', null);

    if ($slug === null) {
        return; // Not a scoped (preview) deployment - nothing to release.
    }

    run('rm -f '.scopeOwnershipMarker($slug));
});

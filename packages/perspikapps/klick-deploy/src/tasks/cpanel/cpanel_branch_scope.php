<?php

namespace Deployer;

use RuntimeException;
use Symfony\Component\Console\Input\InputOption;

option(
    'branch-scope',
    null,
    InputOption::VALUE_OPTIONAL,
    "Branch name identifying an isolated per-branch preview deployment. When set, the host's alias, deploy_path, and database name are all suffixed with a short, deterministic slug derived from this value, so concurrent branches deployed against the same host template never collide. Leave empty for a normal (non-preview) deployment."
);

// DNS restricts a single label (the part between dots) to 63 characters.
// The scoped alias's label is "{subDomain}-{scope}", so that combination -
// not the full FQDN, which also carries the root domain - is what must stay
// under the limit.
const BRANCH_SCOPE_MAX_LABEL_LENGTH = 63;

/**
 * Rewrites alias/deploy_path for an isolated per-branch preview deployment.
 *
 * The host's alias must be configured as a subdomain (e.g. `app-alpha.example.com`)
 * so a sibling subdomain label can be derived for the preview (e.g.
 * `app-alpha-feature-fo-1a2b3c.example.com`). This keeps the result a single,
 * flat DNS label instead of a nested subdomain, which cPanel's SubDomain API
 * does not reliably support.
 *
 * Guarded against:
 * - being applied to anything but an unstable host (a preview must never
 *   silently rewrite a production/staging host's alias/deploy_path/database);
 * - producing a DNS label over 63 characters (cPanel/DNS would otherwise
 *   fail deep inside `cpanel:subdomain` with a much less clear error, or
 *   silently truncate on lenient builds);
 * - being re-applied on top of an already-scoped host in the same process
 *   (idempotent no-op for the same branch, hard failure for a different one -
 *   either way it never compounds the suffix a second time).
 *
 * @return string|null The derived scope slug, or null when $branchScope is
 *                     empty (i.e. this is a normal, non-preview deployment
 *                     and the host is used exactly as configured).
 *
 * @throws RuntimeException If the host isn't labelled unstable, the alias
 *                          isn't a subdomain, the resulting DNS label would
 *                          exceed 63 characters, or this scope is being
 *                          re-applied on top of a different one already set.
 */
function applyBranchScopeOverrides(?string $branchScope): ?string
{
    $branchScope = trim((string) $branchScope);

    if ($branchScope === '') {
        return null;
    }

    $scope = branchScopeSlug($branchScope);

    $existingScope = get('branch_scope', null);
    if ($existingScope !== null) {
        if ($existingScope === $scope) {
            // Already applied for this exact branch - safe no-op instead of
            // compounding the suffix a second time onto get('alias').
            return $existingScope;
        }

        throw new RuntimeException("cpanel:branch_scope has already been applied with scope [{$existingScope}]; refusing to re-apply with a different scope [{$scope}], which would corrupt the alias/deploy_path.");
    }

    if (! isUnstable()) {
        $env = currentHost()->getLabels()['env'] ?? 'production';

        throw new RuntimeException("Refusing to apply per-branch preview scope [{$branchScope}] to host [".get('alias')."]: its env label [{$env}] is not unstable. --branch-scope must never be used against a non-preview (production/staging) host.");
    }

    $alias = get('alias');
    $rootDomain = getRootDomain($alias);
    $subDomain = getSubDomain($alias);

    if (empty($subDomain)) {
        throw new RuntimeException("Cannot derive a per-branch preview alias for [{$alias}]: it is not configured as a subdomain (e.g. app-alpha.example.com).");
    }

    $scopedLabel = $subDomain.'-'.$scope;

    if (strlen($scopedLabel) > BRANCH_SCOPE_MAX_LABEL_LENGTH) {
        throw new RuntimeException("Generated preview subdomain label [{$scopedLabel}] exceeds DNS's ".BRANCH_SCOPE_MAX_LABEL_LENGTH.'-character limit. Shorten the host alias or the branch name.');
    }

    $scopedAlias = $scopedLabel.'.'.$rootDomain;
    $scopedPath = rtrim((string) get('deploy_path'), '/').'-'.$scope;

    info('Preview scope <fg=bright-magenta>'.$branchScope.'</> → alias <fg=bright-cyan>'.$scopedAlias.'</>, path <fg=bright-cyan>'.$scopedPath.'</>');

    set('alias', $scopedAlias);
    set('deploy_path', $scopedPath);
    set('branch_scope', $scope);
    set('branch_scope_source', $branchScope);

    return $scope;
}

desc('Derive an isolated alias/deploy_path/database name for a per-branch preview deployment');
task('cpanel:branch_scope', function () {
    applyBranchScopeOverrides(input()->getOption('branch-scope'));
})->select('type=cpanel');

// Must run before deploy:info, the very first task in the `deploy` chain, so
// every later task — provisioning, env vars, crontab — sees the scoped
// alias/deploy_path rather than the host's literal configuration.
before('deploy:info', 'cpanel:branch_scope');

/**
 * Guards against two different branches silently colliding on the same
 * derived scope slug (branchScopeSlug() is collision-resistant, not
 * collision-free). Writes/checks a small ownership marker file at the
 * *scoped* deploy_path recording the raw branch name that first claimed it:
 * if a later deploy under the same scope carries a different raw branch
 * name, that's a real collision - refuse instead of silently reusing (and
 * corrupting) the other branch's live preview.
 *
 * Runs after deploy:release, once {{deploy_path}} exists remotely - the
 * marker lives one level up so it survives `deploy:release`'s own directory
 * churn (releases/, current symlink, etc.) for the lifetime of the scope.
 */
desc('Guard against two branches colliding on the same preview scope');
task('cpanel:branch_scope_guard', function () {
    $scope = get('branch_scope', null);

    if ($scope === null) {
        return; // Not a scoped (preview) deployment - nothing to guard.
    }

    $branch = get('branch_scope_source');
    $marker = '{{deploy_path}}/../.preview-scope-'.$scope;

    $existing = trim(run("cat {$marker} 2>/dev/null || true"));

    if ($existing !== '' && $existing !== $branch) {
        throw new RuntimeException("Preview scope [{$scope}] is already owned by branch [{$existing}], not [{$branch}]. Refusing to reuse its alias/deploy_path/database - this would silently collide two unrelated branches' previews. If [{$existing}] is stale, tear it down first.");
    }

    run("printf '%s' ".escapeshellarg($branch)." > {$marker}");
})->select('type=cpanel');

after('deploy:release', 'cpanel:branch_scope_guard');

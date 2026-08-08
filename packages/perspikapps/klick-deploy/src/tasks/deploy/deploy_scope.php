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
//       Collision guarding (deploy:scope_guard) and marker release
//       (deploy:scope_release) are their own dedicated files.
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

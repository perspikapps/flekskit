<?php

namespace Deployer;

use RuntimeException;

/**
 * Returns true when the current host is labelled as an unstable environment.
 *
 * Matches by substring (not exact equality) because real host inventories
 * qualify the base label per-region/platform (e.g. `unstable-fr`), not just
 * the bare `unstable` value.
 */
function isUnstable(): bool
{
    return str_contains(currentHost()->getLabels()['env'] ?? 'production', 'unstable');
}

/**
 * Derives a short, deterministic, filesystem/DNS/MySQL-safe slug identifying
 * an isolated preview deployment scope.
 *
 * Different scope values are very unlikely to collide (a 6-hex-digit hash of
 * the full value is always appended, alongside the truncated label), though —
 * being a short hash — collision-resistant rather than collision-free. The
 * result is bounded in length regardless of how long the input is, so it
 * stays safe to use in subdomain labels (DNS 63 char limit) and cPanel
 * database/user names (64 char limit) once combined with the rest of the
 * naming scheme.
 *
 * @throws RuntimeException If $scope contains no alphanumeric characters, or
 *                          $maxLabelLength is less than 1.
 */
function scopeSlug(string $scope, int $maxLabelLength = 10): string
{
    if ($maxLabelLength < 1) {
        throw new RuntimeException("maxLabelLength must be at least 1, got [{$maxLabelLength}].");
    }

    $normalized = strtolower(trim($scope));
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $normalized), '-');

    if ($slug === '') {
        throw new RuntimeException("Cannot derive a preview scope slug from [{$scope}]: it contains no alphanumeric characters.");
    }

    $hash = substr(md5($normalized), 0, 6);
    $label = trim(substr($slug, 0, $maxLabelLength), '-');

    return $label.'-'.$hash;
}

/**
 * Resolves the database/user name for the current host.
 *
 * When a preview scope is active, the name is suffixed with the scope slug
 * so concurrent preview deployments against the same host template never
 * share a database.
 *
 * @throws RuntimeException If required host configuration is missing, or the
 *                          resulting name exceeds cPanel's 64 character limit.
 */
function databaseScopeSlug(int $maxLabelLength = 64): string
{
    // Retrieve the remote user
    $user = currentHost()->get('remote_user');
    if (empty($user)) {
        throw new RuntimeException('No remote user found.');
    }

    // Retrieve the application name
    $name = currentHost()->getLabels()['name'] ?? '';
    if (empty($name)) {
        throw new RuntimeException('No application name found.');
    }

    // Retrieve the environment or use a default value
    $env = currentHost()->getLabels()['env'] ?? 'default';
    if (empty($env)) {
        throw new RuntimeException('No environment found.');
    }

    // Build the database name
    $db_name = $user.'_'.strtolower($name).'_'.strtolower($env);

    // Suffix with the preview scope slug, if any
    $slug = get('scope', null);
    if (! empty($slug)) {
        $db_name .= '_'.$slug;
    }

    // cPanel/MySQL hard-limits database and user names to 64 characters; fail
    // clearly here instead of letting the UAPI call fail with a cryptic error.
    if (strlen($db_name) > $maxLabelLength) {
        throw new RuntimeException("Generated database name [{$db_name}] exceeds the maximum length of {$maxLabelLength} characters. Shorten the application name, environment label, or scope value.");
    }

    return $db_name;
}

/**
 * Extracts the root (registrable) domain from a fully qualified domain name,
 * e.g. `app-alpha.example.com` -> `example.com`.
 *
 * Pure string parsing, not a cPanel API call - shared by anything that needs
 * to split an alias into a subdomain label and its parent domain, including
 * per-branch preview scoping and cPanel's own subdomain provisioning.
 */
function getRootDomain($fqdn)
{
    $parts = explode('.', $fqdn);
    $numParts = count($parts);

    if ($numParts > 2) {
        // Combine the last two parts to create the root domain
        $rootDomain = $parts[$numParts - 2].'.'.$parts[$numParts - 1];
    } else {
        $rootDomain = $fqdn;
    }

    return $rootDomain;
}

/**
 * Extracts the subdomain label from a fully qualified domain name, e.g.
 * `app-alpha.example.com` -> `app-alpha`. Empty when $fqdn is already a bare
 * root domain.
 */
function getSubDomain($fqdn)
{
    $rootDomain = getRootDomain(trim($fqdn));
    $subDomain = trim(str_replace($rootDomain, '', $fqdn), '.');

    return $subDomain;
}

/**
 * Returns the path of the ownership marker used by deploy:scope_guard /
 * deploy:scope_release to claim/release a preview scope slug.
 *
 * Lives one level above {{deploy_path}} so it survives deploy:release's own
 * directory churn (releases/, current symlink, ...) for the lifetime of the
 * scope, and is shared by both the guard (claim) and release (unclaim) tasks
 * so they can never drift on where the marker actually lives.
 */
function scopeOwnershipMarker(string $slug): string
{
    return '{{deploy_path}}/../.preview-scope-'.$slug;
}

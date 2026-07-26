<?php

namespace Deployer;

use RuntimeException;

/**
 * Returns true when the current host is labelled as an unstable environment.
 */
function isUnstable(): bool
{
    return (currentHost()->getLabels()['env'] ?? 'production') === 'unstable';
}

/**
 * Derives a short, deterministic, filesystem/DNS/MySQL-safe slug identifying a
 * per-branch preview deployment.
 *
 * Two different branch names always produce two different slugs (a short hash
 * of the full branch name is always appended), and the result is bounded in
 * length regardless of how long the branch name is, so it stays safe to use in
 * subdomain labels (DNS 63 char limit) and cPanel database/user names (64 char
 * limit) once combined with the rest of the naming scheme.
 *
 * @throws RuntimeException If the branch name contains no alphanumeric characters.
 */
function branchScopeSlug(string $branch, int $maxLabelLength = 10): string
{
    $normalized = strtolower(trim($branch));
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $normalized), '-');

    if ($slug === '') {
        throw new RuntimeException("Cannot derive a preview scope from branch name [{$branch}]: it contains no alphanumeric characters.");
    }

    $hash = substr(md5($normalized), 0, 6);
    $label = trim(substr($slug, 0, $maxLabelLength), '-');

    return $label.'-'.$hash;
}

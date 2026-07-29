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
 * Different branch names are very unlikely to collide (a 6-hex-digit hash of
 * the full branch name is always appended, alongside the truncated label),
 * though — being a short hash — collision-resistant rather than collision-free.
 * The result is bounded in length regardless of how long the branch name is,
 * so it stays safe to use in subdomain labels (DNS 63 char limit) and cPanel
 * database/user names (64 char limit) once combined with the rest of the
 * naming scheme.
 *
 * @throws RuntimeException If the branch name contains no alphanumeric
 *                           characters, or $maxLabelLength is less than 1.
 */
function branchScopeSlug(string $branch, int $maxLabelLength = 10): string
{
    if ($maxLabelLength < 1) {
        throw new RuntimeException("maxLabelLength must be at least 1, got [{$maxLabelLength}].");
    }

    $normalized = strtolower(trim($branch));
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $normalized), '-');

    if ($slug === '') {
        throw new RuntimeException("Cannot derive a preview scope from branch name [{$branch}]: it contains no alphanumeric characters.");
    }

    $hash = substr(md5($normalized), 0, 6);
    $label = trim(substr($slug, 0, $maxLabelLength), '-');

    return $label.'-'.$hash;
}

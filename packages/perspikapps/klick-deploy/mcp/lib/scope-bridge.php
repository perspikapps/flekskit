<?php

/**
 * Standalone bridge invoked by the MCP server (see scope.mjs) to compute
 * exactly the alias/deploy_path/database-suffix a preview deployment scope
 * would use — by loading the *real* klick-deploy Deployer recipe functions
 * (scopeSlug, getRootDomain, getSubDomain) instead of reimplementing the same
 * string logic a second time in JavaScript.
 *
 * All three functions are pure (no Deployer runtime calls), and live in
 * helpers.php, which has no top-level Deployer calls of its own - so this
 * can `require` it directly with no stubbing needed, unlike code that touches
 * cpanel.php's task definitions.
 *
 * Usage: php scope-bridge.php <alias> <deploy_path> <scope-value>
 * Output: a single JSON object on stdout, or a message on stderr + exit 1.
 */

require __DIR__.'/../../src/tasks/helpers.php';

[, $alias, $deployPath, $scopeValue] = $argv + [null, null, null, null];

if (empty($alias) || empty($deployPath) || empty($scopeValue)) {
    fwrite(STDERR, "Usage: php scope-bridge.php <alias> <deploy_path> <scope-value>\n");
    exit(1);
}

try {
    $slug = \Deployer\scopeSlug($scopeValue);
    $rootDomain = \Deployer\getRootDomain($alias);
    $subDomain = \Deployer\getSubDomain($alias);

    if ($subDomain === '') {
        throw new \RuntimeException("Alias [{$alias}] is not configured as a subdomain (e.g. app-alpha.example.com); preview scoping cannot derive a sibling subdomain from it.");
    }

    echo json_encode([
        'scope' => $slug,
        'alias' => $subDomain.'-'.$slug.'.'.$rootDomain,
        'deployPath' => rtrim($deployPath, '/').'-'.$slug,
    ]);
} catch (\Throwable $e) {
    fwrite(STDERR, $e->getMessage()."\n");
    exit(1);
}

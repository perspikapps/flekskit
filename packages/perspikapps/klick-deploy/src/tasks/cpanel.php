<?php

namespace Deployer;

use RuntimeException;

/**
 * Builds the `key=value` argument list for the uapi/cpapi2 CLIs.
 *
 * Both CLIs require URI-encoded values; rawurlencode() also makes every value
 * shell-safe, so a value with a space (e.g. `ALL PRIVILEGES`) or a shell
 * metacharacter stays a single argument.
 *
 * @param  array<string, scalar>|null  $args
 */
function cpanelCliArgs(?array $args): string
{
    $pairs = [];

    foreach ($args ?? [] as $key => $value) {
        $pairs[] = $key.'='.rawurlencode((string) $value);
    }

    return implode(' ', $pairs);
}

/**
 * Calls the cPanel UAPI for a given module and function.
 *
 * @param  string  $module  The cPanel module name.
 * @param  string  $function  The function to call within the module.
 * @param  array  $args  Arguments for the API call.
 * @param  string  $token  The cPanel API token.
 * @param  bool  $tolerant  When true, an API error is logged as a warning and
 *                          returned instead of thrown. Use for idempotent
 *                          cleanup (e.g. deleting a resource that may already
 *                          be gone), never for provisioning.
 * @return object The decoded JSON result from the API.
 *
 * @throws RuntimeException If the token is missing or the API returns errors
 *                          and $tolerant is false.
 *
 * @desc This function wraps a cURL call to the cPanel UAPI, handling errors and decoding the response.
 */
function uapi($module, $function, $args, $token = null, bool $tolerant = false)
{
    $args = cpanelCliArgs($args);

    $result = json_decode(run("uapi --output=json $module $function ".$args))->result;

    if (isset($result->errors) && ! empty($result->errors)) {
        $message = 'Error: '.implode(', ', $result->errors);

        if ($tolerant) {
            warning($message);

            return $result;
        }

        // Log and throw if API returns errors
        throw new RuntimeException($message);
    }

    return $result;
}

/**
 * Calls the legacy cPanel API 2 for a given module and function.
 *
 * Some modules/functions (e.g. `SubDomain::delsubdomain` for removing a
 * per-branch preview's subdomain) are only reliable via API 2 on some cPanel
 * builds, unlike the rest of this recipe which uses UAPI. Kept as a distinct
 * helper (rather than folded into uapi()) because API 2's CLI/JSON shape is
 * different: results are reported per-module/per-function via
 * `cpanelresult.event.result` and `cpanelresult.data[].result`, not a single
 * top-level `result.errors` array.
 *
 * @param  string  $module  The cPanel API 2 module name.
 * @param  string  $function  The function to call within the module.
 * @param  array  $args  Arguments for the API call.
 * @param  string  $token  The cPanel API token.
 * @param  bool  $tolerant  When true, an API error is logged as a warning and
 *                          returned instead of thrown. Use for idempotent
 *                          cleanup (e.g. deleting a resource that may already
 *                          be gone), never for provisioning.
 * @return object The decoded `cpanelresult` object from the API.
 *
 * @throws RuntimeException If the API returns a failure and $tolerant is false.
 */
function api2($module, $function, $args, $token = null, bool $tolerant = false)
{
    $args = cpanelCliArgs($args);

    $decoded = json_decode(run("/usr/local/cpanel/bin/cpapi2 --output=json $module $function ".$args));
    $result = $decoded->cpanelresult ?? $decoded;

    // API 2 reports failure via event.result === 0, with the reason nested
    // in the corresponding data[] entry rather than a flat errors array.
    $failed = isset($result->event->result) && (int) $result->event->result === 0;
    $reason = null;

    foreach ((array) ($result->data ?? []) as $entry) {
        if (isset($entry->result) && (int) $entry->result === 0) {
            $failed = true;
            $reason = $entry->reason ?? $reason;

            break;
        }
    }

    if ($failed) {
        $message = 'Error: '.($reason ?? $result->event->reason ?? 'cPanel API 2 call failed');

        if ($tolerant) {
            warning($message);

            return $result;
        }

        // Log and throw if API returns errors
        throw new RuntimeException($message);
    }

    return $result;
}

/**
 * Domain a host's first label hangs off: "app-alpha.example.co.uk" gives
 * "example.co.uk". A two-label name is its own root.
 * shortcut: no public-suffix list, so a three-label apex ("example.co.uk")
 * reads as label "example" of "co.uk"; cpanel:subdomain resolves the real
 * root from the account's domains (splitOnAccountDomain) and fails clearly.
 */
function getRootDomain($fqdn)
{
    $parts = explode('.', trim($fqdn), 2);

    return substr_count(trim($fqdn), '.') >= 2 ? $parts[1] : trim($fqdn);
}

/**
 * First label of a host with at least three labels, '' otherwise.
 */
function getSubDomain($fqdn)
{
    return substr_count(trim($fqdn), '.') >= 2 ? explode('.', trim($fqdn), 2)[0] : '';
}

/**
 * Splits a host into [subdomain, root] using the longest of the cPanel
 * account's own domains it ends with, so multi-label suffixes such as
 * .co.uk resolve correctly. Null when no account domain matches.
 *
 * @param  array<int, string|null>  $accountDomains
 * @return array{0: string, 1: string}|null
 */
function splitOnAccountDomain(string $fqdn, array $accountDomains): ?array
{
    $root = null;

    foreach (array_filter($accountDomains) as $domain) {
        if (str_ends_with($fqdn, '.'.$domain) && strlen($domain) > strlen($root ?? '')) {
            $root = $domain;
        }
    }

    return $root === null ? null : [substr($fqdn, 0, -strlen($root) - 1), $root];
}

function searchDomain($domains, $fdqn)
{
    return array_search($fdqn, array_column($domains, 'domain'));
}

// Load additional cPanel-related deployment tasks
require_once __DIR__.'/crypto.php';
require_once __DIR__.'/set_env.php';
require_once __DIR__.'/cpanel/cpanel_branch_scope.php'; // Isolated per-branch preview deployments
require_once __DIR__.'/cpanel/cpanel_writable.php';
require_once __DIR__.'/cpanel/cpanel_database.php';
require_once __DIR__.'/cpanel/cpanel_domain.php';
require_once __DIR__.'/cpanel/cpanel_mail.php';
require_once __DIR__.'/cpanel/cpanel_htaccess.php';
require_once __DIR__.'/cpanel/cpanel_teardown.php'; // Removes a per-branch preview deployment

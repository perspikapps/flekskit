<?php

namespace Deployer;

use RuntimeException;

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
 *                           and $tolerant is false.
 *
 * @desc This function wraps a cURL call to the cPanel UAPI, handling errors and decoding the response.
 */
function uapi($module, $function, $args, $token = null, bool $tolerant = false)
{
    // Init args if not set
    if (empty($args)) {
        $args = '';
    } else {
        $args = array_map(function ($key, $value) {
            return "$key=$value";
        }, array_keys($args), $args);

        $args = implode(' ', $args);
    }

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

function getSubDomain($fqdn)
{
    $rootDomain = getRootDomain(trim($fqdn));
    $subDomain = trim(str_replace($rootDomain, '', $fqdn), '.');

    return $subDomain;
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

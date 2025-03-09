<?php

namespace Deployer;

desc('Add subdomain if not exists');

// Define a task to add a subdomain if it doesn't already exist
task('cpanel:subdomain', function () {

    // Retrieve the alias (subdomain) and deployment path from the current host configuration
    $alias = get('alias');
    $deploy_path = get('deploy_path');

    // Validate that the alias (hostname) is provided
    if (empty($alias)) {
        throw new \RuntimeException('No hostname found.');
    }

    // Validate that the deployment path is provided
    if (empty($deploy_path)) {
        throw new \RuntimeException('No deploy path found.');
    }

    // Fetch all domains (including subdomains) using the cPanel API
    $domains = uapi('DomainInfo', 'domains_data', null);

    // Ensure that domains data is retrieved successfully
    if (empty($domains)) {
        throw new \RuntimeException('No domains found.');
    }

    // Check if the alias exists as an addon domain
    $domidx = array_search($alias, array_column($domains->data->addon_domains, 'domain'));

    // Check if the alias exists as a subdomain
    $subidx = array_search($alias, array_column($domains->data->sub_domains, 'domain'));

    // If the alias exists as an addon domain, validate its document root
    if ($domidx !== false) {
        info('Domain <fg=bright-magenta>'.$alias.'</> already exists as an addon domain');

        if ($domains->data->addon_domains[$domidx]->documentroot !== $deploy_path) {
            throw new \RuntimeException('Subdomain <fg=bright-magenta>'.$alias."</> already exists but the document root is different.\nPlease remove it manually or change the deploy path.");
        }
    }
    // If the alias exists as a subdomain, validate its document root
    elseif ($subidx !== false) {
        info('Domain <fg=bright-magenta>'.$alias.'</> already exists as a subdomain');

        if ($domains->data->sub_domains[$subidx]->documentroot !== $deploy_path) {
            throw new \RuntimeException('Subdomain <fg=bright-magenta>'.$alias."</> already exists but the document root is different.\nPlease remove it manually or change the deploy path.");
        }
    }
    // If the alias is a valid subdomain (e.g., sub.example.com), create it
    elseif (strpos($alias, '.') !== false && count(explode('.', $alias)) > 2) {

        info('Create subdomain <fg=bright-magenta>'.$alias.'</> for <fg=bright-magenta>'.$deploy_path.'</>');

        $root_domain = explode('.', $alias, 2)[1]; // Extract the root domain from the alias
        $subdomain = explode('.', $alias)[0]; // Extract the subdomain part

        // Use the cPanel API to add the subdomain
        uapi('SubDomain', 'addsubdomain', [
            'domain' => $subdomain,
            'rootdomain' => $root_domain,
            'dir' => $deploy_path, // Set the document root
        ]);
    }
})->select('type=cpanel');

// Ensure the subdomain task runs after the release task
after('deploy:release', 'cpanel:subdomain');

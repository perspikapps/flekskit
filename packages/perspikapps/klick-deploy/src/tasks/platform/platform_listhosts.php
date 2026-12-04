<?php

namespace Deployer;

/**
 * Prints the aliases of the selected hosts as JSON.
 */
desc('List selected hosts');
task('platform:listhosts', function () {

    $host = array_map(function ($host) {
        return $host->get('alias');
    }, selectedHosts());

    echo json_encode($host, JSON_PRETTY_PRINT);
})->once();

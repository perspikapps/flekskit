<?php

namespace Deployer;

/**
 * Prints a machine-parseable marker with the final deployed URL after a
 * successful deploy. actions/run-deployer greps this out of the command's
 * output and exposes it as the `deploy-url` step/action output, so CI can
 * (e.g.) comment the URL on the triggering pull request.
 *
 * Runs after cpanel:branch_scope (or any other alias override) has already
 * applied, so {{alias}} always reflects the real deployed host.
 */
task('deploy:report_url', function () {
    writeln('##KLICK_DEPLOY_URL##https://'.get('alias'));
})->hidden();

after('deploy:symlink', 'deploy:report_url');

<?php

namespace Deployer;

/**
 * Enables/disables application modules from the host's `modules` setting:
 * a space-separated list (or array) of module names to enable exclusively,
 * or only `!Name` entries to enable all modules except those.
 */
desc('Activate the host\'s modules');
task('modules:activate', function () {

    $modules = get('modules', []);

    // A space-separated string becomes a list; drop empty entries so an unset
    // or blank value means "enable all" rather than `module:enable ''`.
    if (is_string($modules)) {
        $modules = preg_split('/\s+/', trim($modules));
    }
    $modules = array_values(array_filter((array) $modules, fn ($module) => $module !== ''));

    $enable = array_filter($modules, function ($module) {
        return ! str_starts_with($module, '!');
    });

    $disable = array_filter($modules, function ($module) {
        return \str_starts_with($module, '!');
    });

    if (empty($modules) || empty($enable)) {
        info('No modules to enable, enabling all modules');
        artisan('module:enable --all')();

        foreach ($disable as $module) {
            info('Disabling module: <fg=yellow>'.$module.'</>');
            artisan('module:disable '.substr($module, 1))();
        }
    } else {
        info('<fg=yellow>Disabling all modules</>');
        artisan('module:disable --all')();

        foreach ($enable as $module) {
            info('Enabling module: <fg=green>'.$module.'</>');
            artisan('module:enable '.$module)();
        }
    }

    artisan('module:list', ['showOutput'])();
});

// Ensure the task runs after the setup step
before('deploy:symlink', 'modules:activate');

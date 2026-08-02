<?php

namespace Modules\SynoPkgHub\Actions;

use Illuminate\Support\Facades\Config;

/**
 * SeedGithubAppConfig Action
 *
 * Injects the module's own GitHub App credentials, declared under
 * `config('synopkghub.github-app')`, into the `github-app` package config as
 * the `synopkghub` app entry. This lets the module ship its own App settings
 * without the core `config/github-app.php` having to know about the module.
 */
class SeedGithubAppConfig
{
    /**
     * The key the module's GitHub App is registered under in `github-app.app`.
     */
    public const APP_KEY = 'synopkghub';

    public function handle(): void
    {
        /** @var array<string, mixed> $moduleConfig */
        $moduleConfig = Config::get('synopkghub.github-app', []);

        if ($moduleConfig === []) {
            return;
        }

        /** @var array<string, mixed> $existing */
        $existing = Config::get('github-app.app.'.self::APP_KEY, []);

        Config::set('github-app.app.'.self::APP_KEY, array_merge($existing, $moduleConfig));
    }
}

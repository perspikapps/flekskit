<?php

namespace Perspikapps\KlickNative\Commands;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Perspikapps\KlickNative\Actions\PrepareMobileBundle;
use RuntimeException;

class PrepareMobileBundleCommand extends Command
{
    protected $signature = 'klick-native:prepare
        {--api-url= : Server base URL the app talks to (https)}
        {--app-id= : Reverse-DNS application id}
        {--app-version= : Semver version of this build}
        {--pins= : Comma separated base64 SPKI pins}
        {--staging= : Staging directory}
        {--allow-insecure : Accept an http:// API URL (local development)}
        {--dry-run : Print the manifest without copying anything}';

    protected $description = 'Stage a sanitized copy of the app for a NativePHP build (mobile surfaces only)';

    public function handle(PrepareMobileBundle $prepare): int
    {
        try {
            $manifest = $prepare->handle(
                apiUrl: (string) ($this->option('api-url') ?: config('klick-native.api.base_url')),
                appId: (string) ($this->option('app-id') ?: config('nativephp.app_id')),
                version: (string) ($this->option('app-version') ?: config('nativephp.version')),
                staging: $this->option('staging') ?: null,
                dryRun: (bool) $this->option('dry-run'),
                pins: array_values(array_filter(explode(',', (string) $this->option('pins')))),
                allowInsecure: (bool) $this->option('allow-insecure'),
            );
        } catch (InvalidArgumentException|RuntimeException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->line(json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        if (! $this->option('dry-run')) {
            $this->components->info("Staged in {$manifest['staging']}. Run composer install and the NativePHP build there.");
        }

        return self::SUCCESS;
    }
}

<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Enums\BuildStrategy;
use Modules\Kontext\Enums\SourceType;
use Modules\Kontext\Exceptions\DeploymentException;

/**
 * The shell command the Kontext bridge spawns inside the runtime image
 * (`KONTEXT_COMMAND`), derived from a source snapshot.
 */
class BuildRuntimeCommand
{
    protected const PACKAGE_PATTERN = '/^(@[a-z0-9][a-z0-9._-]*\/)?[a-zA-Z0-9][a-zA-Z0-9._-]*$/';

    protected const VERSION_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._+~^-]*$/';

    /**
     * @param  array<string, mixed>  $source
     */
    public function handle(array $source): ?string
    {
        $args = collect($source['args'] ?? [])->map(fn ($arg) => escapeshellarg((string) $arg))->implode(' ');
        $type = SourceType::from($source['type']);

        if ($type === SourceType::GitHub) {
            if (($source['build_strategy'] ?? null) === BuildStrategy::Dockerfile->value && ($source['transport'] ?? 'stdio') === 'http') {
                return null;
            }

            $command = trim((string) ($source['command'] ?? ''));

            if ($command === '') {
                $command = ($source['build_strategy'] ?? null) === BuildStrategy::Node->value ? 'npm start --silent' : null;
            }

            return $command ? trim($command.' '.$args) : throw new DeploymentException('A start command is required for this build strategy.');
        }

        $package = (string) ($source['package'] ?? '');
        $version = (string) ($source['version'] ?? '');

        if (! preg_match(self::PACKAGE_PATTERN, $package)) {
            throw new DeploymentException("Invalid package name: {$package}");
        }

        if ($version !== '' && $version !== 'latest' && ! preg_match(self::VERSION_PATTERN, $version)) {
            throw new DeploymentException("Invalid package version: {$version}");
        }

        $pinned = $version !== '' && $version !== 'latest';

        $command = match ($type) {
            SourceType::Npm => 'npx -y '.escapeshellarg($package.($pinned ? "@{$version}" : '@latest')),
            SourceType::PyPI => 'uvx '.escapeshellarg($package.($pinned ? "=={$version}" : '')),
        };

        return trim($command.' '.$args);
    }
}

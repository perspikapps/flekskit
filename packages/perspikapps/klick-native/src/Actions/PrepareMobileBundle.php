<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;

/**
 * Stage the repository for a NativePHP build without touching the working
 * tree: copy it minus the exclusions, restrict modules to the mobile ones,
 * write the sanitized .env and a NativePHP config carrying the cleanup
 * lists, and record a manifest of what was done.
 */
class PrepareMobileBundle
{
    public function __construct(
        protected Filesystem $files,
        protected SurfaceRegistry $surfaces,
        protected RepositoryInterface $modules,
        protected ComputeBundleExclusions $exclusions,
        protected SanitizeBundleEnvironment $environment,
    ) {}

    /**
     * @return array<string, mixed> the build manifest
     */
    public function handle(string $apiUrl, string $appId, string $version, ?string $staging = null, bool $dryRun = false, array $pins = [], bool $allowInsecure = false): array
    {
        $this->validate($apiUrl, $appId, $version, $allowInsecure);

        $staging ??= (string) config('klick-native.bundle.staging_path');
        $exclude = $this->exclusions->handle();
        $mobileModules = $this->surfaces->declarations()->pluck('module')->filter()->values()->all();

        $env = $this->environment->handle($_ENV + $_SERVER, [
            'KLICK_NATIVE_API_URL' => rtrim($apiUrl, '/'),
            'KLICK_NATIVE_API_PINS' => $pins === [] ? null : implode(',', $pins),
            'NATIVEPHP_APP_ID' => $appId,
            'NATIVEPHP_APP_VERSION' => $version,
            'APP_URL' => 'http://127.0.0.1',
        ]);

        $manifest = [
            'surfaces' => $this->surfaces->declarations()->keys()->all(),
            'modules' => $mobileModules,
            'excluded' => $exclude,
            'env_keys' => array_keys($env),
            'app_id' => $appId,
            'version' => $version,
            'api_url' => rtrim($apiUrl, '/'),
            'staging' => $staging,
            'git' => trim((string) @shell_exec('git -C '.escapeshellarg(base_path()).' rev-parse --short HEAD 2>/dev/null')) ?: null,
        ];

        $this->assertSafeStaging($staging);

        if ($dryRun) {
            return $manifest;
        }

        $this->copy(base_path(), $staging, $exclude);
        $this->files->put($staging.'/modules_statuses.json', json_encode($this->statuses($mobileModules), JSON_PRETTY_PRINT)."\n");
        $this->files->put($staging.'/.env', $this->environment->toDotenv($env));
        $this->files->put($staging.'/config/nativephp.php', $this->nativeConfig($exclude));
        $this->files->put($staging.'/klick-native-manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");

        return $manifest;
    }

    protected function validate(string $apiUrl, string $appId, string $version, bool $allowInsecure): void
    {
        if (! filter_var($apiUrl, FILTER_VALIDATE_URL) || (! $allowInsecure && ! str_starts_with($apiUrl, 'https://'))) {
            throw new InvalidArgumentException('The API URL must be an https:// URL.');
        }

        if (! preg_match('/^[a-z][a-z0-9_]*(\.[a-z0-9_]+)+$/', $appId)) {
            throw new InvalidArgumentException('The app id must be reverse-DNS, e.g. com.example.fleet.');
        }

        if (! preg_match('/^\d+\.\d+\.\d+([-+][0-9A-Za-z.-]+)?$/', $version)) {
            throw new InvalidArgumentException('The version must be semver, e.g. 1.4.0.');
        }

        if ($this->surfaces->isEmpty()) {
            throw new InvalidArgumentException('No enabled module declares a mobile surface.');
        }
    }

    /**
     * The staging directory is wiped before copying: it must never be the
     * source tree, one of its parents, or a source directory. Inside the
     * repository only storage/klick-native is allowed.
     */
    public function assertSafeStaging(string $staging): void
    {
        $normalize = fn (string $path) => rtrim(str_replace('\\', '/', $this->resolve($path)), '/');
        $target = $normalize($staging);
        $base = $normalize(base_path());
        $allowed = $normalize(storage_path('klick-native'));

        $isAncestorOrSelf = $target === '' || $target === $base || str_starts_with($base.'/', $target.'/');
        $insideRepository = str_starts_with($target.'/', $base.'/');
        $insideAllowed = str_starts_with($target.'/', $allowed.'/') && $target !== $allowed;

        if ($isAncestorOrSelf || ($insideRepository && ! $insideAllowed)) {
            throw new InvalidArgumentException("Refusing to stage into [{$staging}]: use a directory outside the repository or under storage/klick-native.");
        }
    }

    /**
     * Absolute path with "." and ".." resolved, whether or not it exists yet.
     */
    protected function resolve(string $path): string
    {
        $path = str_starts_with($path, '/') ? $path : getcwd().'/'.$path;
        $parts = [];

        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }

            $part === '..' ? array_pop($parts) : $parts[] = $part;
        }

        return '/'.implode('/', $parts);
    }

    /**
     * @param  list<string>  $exclude
     */
    protected function copy(string $source, string $target, array $exclude): void
    {
        $this->files->deleteDirectory($target);
        $this->files->ensureDirectoryExists($target);

        $this->copyDirectory($source, $target, '', $exclude);
    }

    /**
     * Recursive copy that never descends into excluded directories.
     *
     * @param  list<string>  $exclude
     */
    protected function copyDirectory(string $source, string $target, string $relative, array $exclude): void
    {
        foreach (new \FilesystemIterator($source.($relative === '' ? '' : '/'.$relative), \FilesystemIterator::SKIP_DOTS) as $entry) {
            $path = ltrim($relative.'/'.$entry->getFilename(), '/');

            if ($this->excluded($path, $exclude) || $entry->getPathname() === $target) {
                continue;
            }

            if ($entry->isDir()) {
                $this->files->ensureDirectoryExists($target.'/'.$path);
                $this->copyDirectory($source, $target, $path, $exclude);

                continue;
            }

            $this->files->copy($entry->getPathname(), $target.'/'.$path);
        }
    }

    /**
     * @param  list<string>  $exclude
     */
    public function excluded(string $relative, array $exclude): bool
    {
        foreach ($exclude as $pattern) {
            if ($relative === $pattern || str_starts_with($relative, rtrim($pattern, '/').'/') || fnmatch($pattern, $relative, FNM_PATHNAME)) {
                return true;
            }
        }

        return false;
    }

    protected function relative(string $base, string $path): string
    {
        return ltrim(substr($path, strlen(rtrim($base, '/'))), '/');
    }

    /**
     * @param  list<string>  $mobileModules
     * @return array<string, bool>
     */
    protected function statuses(array $mobileModules): array
    {
        return collect($this->modules->all())
            ->mapWithKeys(fn ($module) => [$module->getName() => in_array($module->getName(), $mobileModules, true)])
            ->all();
    }

    /**
     * NativePHP config of the staging copy: the package defaults (env()
     * calls intact) plus the cleanup lists computed here.
     *
     * @param  list<string>  $exclude
     */
    protected function nativeConfig(array $exclude): string
    {
        $deny = (array) config('klick-native.bundle.env_deny_patterns', []);

        return "<?php\n\n// Generated by klick-native:prepare — do not edit.\n\$config = require base_path('vendor/nativephp/mobile/config/nativephp.php');\n\n"
            .'return array_replace($config, '.var_export([
                'cleanup_exclude_files' => array_values(array_unique([...$exclude, 'storage/logs', 'storage/framework/sessions', 'storage/framework/cache'])),
                'cleanup_env_keys' => $deny,
            ], true).");\n";
    }
}

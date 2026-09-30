<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Support\Str;
use RuntimeException;

/**
 * Build the .env shipped inside the app from an allowlist — never by
 * copying the server's. A fresh APP_KEY is generated for every build.
 */
class SanitizeBundleEnvironment
{
    /**
     * @param  array<string, string|null>  $source  the build machine's environment
     * @param  array<string, string|null>  $overrides  values computed by the build (API URL, version, ...)
     * @return array<string, string>
     */
    public function handle(array $source, array $overrides = []): array
    {
        $allowlist = (array) config('klick-native.bundle.env_allowlist', []);
        $env = [];

        foreach ($allowlist as $key) {
            if (isset($source[$key]) && $source[$key] !== '') {
                $env[$key] = (string) $source[$key];
            }
        }

        $env = [
            ...$env,
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
            'FLEKSKIT_SURFACE' => 'mobile',
            'DB_CONNECTION' => 'sqlite',
            'SESSION_DRIVER' => 'file',
            'CACHE_STORE' => 'file',
            'QUEUE_CONNECTION' => 'sync',
            'LOG_CHANNEL' => 'single',
            'LOG_LEVEL' => 'warning',
            'NATIVEPHP_START_URL' => '/klick-native',
            'NATIVEPHP_DEEPLINK_SCHEME' => (string) config('klick-native.enrollment.scheme', 'flekskit'),
            ...array_map(fn ($value) => (string) $value, array_filter($overrides, fn ($value) => $value !== null)),
        ];

        foreach (array_keys($env) as $key) {
            if ($this->denied($key)) {
                throw new RuntimeException("Refusing to bundle environment key [{$key}]: it matches a denied pattern.");
            }
        }

        return $env;
    }

    /**
     * Render as a .env file.
     *
     * @param  array<string, string>  $env
     */
    public function toDotenv(array $env): string
    {
        return collect($env)
            ->map(fn (string $value, string $key) => $key.'='.(preg_match('/[\s#"\'$]/', $value) ? '"'.addcslashes($value, '"\\$').'"' : $value))
            ->implode("\n")."\n";
    }

    public function denied(string $key): bool
    {
        return collect((array) config('klick-native.bundle.env_deny_patterns', []))
            ->contains(fn (string $pattern) => Str::is($pattern, $key));
    }
}

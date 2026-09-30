<?php

namespace Perspikapps\KlickNative;

use Closure;
use Perspikapps\KlickNative\Enums\SurfaceKind;

/**
 * Which surface the application runs as (FLEKSKIT_SURFACE=server|mobile).
 *
 * Deliberately static and container-free: bootstrap/providers.php reads it
 * before any service provider is registered.
 */
final class Surface
{
    private static ?SurfaceKind $fake = null;

    public static function current(): SurfaceKind
    {
        if (self::$fake !== null) {
            return self::$fake;
        }

        $value = function_exists('app') && app()->bound('config')
            ? config('flekskit.surface')
            : null;

        $value ??= $_ENV['FLEKSKIT_SURFACE'] ?? $_SERVER['FLEKSKIT_SURFACE'] ?? getenv('FLEKSKIT_SURFACE') ?: null;

        return SurfaceKind::tryFrom((string) $value) ?? SurfaceKind::Server;
    }

    public static function isMobile(): bool
    {
        return self::current() === SurfaceKind::Mobile;
    }

    public static function isServer(): bool
    {
        return self::current() === SurfaceKind::Server;
    }

    /**
     * Run the callback matching the current surface and return its result.
     *
     * @template TMobile
     * @template TServer
     *
     * @param  Closure(): TMobile|null  $mobile
     * @param  Closure(): TServer|null  $server
     * @return TMobile|TServer|null
     */
    public static function when(?Closure $mobile = null, ?Closure $server = null): mixed
    {
        $callback = self::isMobile() ? $mobile : $server;

        return $callback?->__invoke();
    }

    /**
     * Force a surface (tests, local emulation).
     */
    public static function fake(SurfaceKind $kind): void
    {
        self::$fake = $kind;
    }

    /**
     * Stop forcing a surface.
     */
    public static function restore(): void
    {
        self::$fake = null;
    }
}

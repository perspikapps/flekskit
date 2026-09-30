<?php

namespace Perspikapps\KlickNative\Surfaces;

use Perspikapps\KlickNative\Contracts\MobileSurface;

/**
 * A mobile surface together with where it was declared (module name, path)
 * and the route/migration files of its module.json declaration.
 */
final readonly class SurfaceDeclaration
{
    /**
     * @param  list<string>  $routes  route files relative to the module path
     */
    public function __construct(
        public MobileSurface $surface,
        public ?string $module,
        public ?string $path,
        public array $routes = [],
        public ?string $migrations = null,
    ) {}

    /**
     * Absolute path of the device-only migrations directory, if any.
     */
    public function migrationsPath(): ?string
    {
        if ($this->migrations === null || $this->path === null) {
            return null;
        }

        $path = rtrim($this->path, '/').'/'.ltrim($this->migrations, '/');

        return is_dir($path) ? $path : null;
    }
}

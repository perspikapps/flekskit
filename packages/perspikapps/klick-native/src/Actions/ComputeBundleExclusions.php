<?php

namespace Perspikapps\KlickNative\Actions;

use Nwidart\Modules\Contracts\RepositoryInterface;
use Perspikapps\KlickNative\Surfaces\SurfaceDeclaration;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;

/**
 * Paths (relative to the repository root) stripped from the mobile bundle:
 * tooling, server-only code, modules without a mobile surface, and the
 * server parts (Filament, web/api routes, server migrations) of the ones
 * that have one.
 */
class ComputeBundleExclusions
{
    public function __construct(
        protected SurfaceRegistry $surfaces,
        protected RepositoryInterface $modules,
    ) {}

    /**
     * @return list<string>
     */
    public function handle(): array
    {
        $config = (array) config('klick-native.bundle');
        $mobileModules = $this->surfaces->declarations()->pluck('module')->filter()->all();
        $exclude = (array) ($config['always_exclude'] ?? []);

        foreach ($this->modules->all() as $module) {
            $name = $module->getName();

            if (! in_array($name, $mobileModules, true)) {
                $exclude[] = "modules/{$name}";

                continue;
            }

            foreach ((array) ($config['module_excludes'] ?? []) as $path) {
                $exclude[] = "modules/{$name}/{$path}";
            }

            $exclude[] = "modules/{$name}/database/migrations/*.php";
        }

        foreach ((array) ($config['exclude_packages'] ?? []) as $package) {
            $exclude[] = "packages/perspikapps/{$package}";
            $exclude[] = "vendor/perspikapps/{$package}";
        }

        $includes = [];

        $this->surfaces->declarations()->each(function (SurfaceDeclaration $declaration) use (&$exclude, &$includes) {
            array_push($exclude, ...$declaration->surface->bundleExcludes());
            array_push($includes, ...$declaration->surface->bundleIncludes());
        });

        $exclude = array_values(array_diff(array_unique($exclude), $includes));
        sort($exclude);

        return $exclude;
    }
}

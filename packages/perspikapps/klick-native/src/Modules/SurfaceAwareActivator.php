<?php

namespace Perspikapps\KlickNative\Modules;

use Illuminate\Support\Facades\File;
use Nwidart\Modules\Activators\FileActivator;
use Nwidart\Modules\Module;
use Perspikapps\KlickNative\Surface;

/**
 * nwidart's file activator, plus one rule on the mobile surface: a module
 * that does not declare "surfaces.mobile" in its module.json is disabled,
 * so none of its providers (routes, Filament, listeners) boot on a phone.
 * On the server surface it behaves exactly like FileActivator.
 */
class SurfaceAwareActivator extends FileActivator
{
    /** @var array<string, bool> */
    protected array $declaresMobile = [];

    public function hasStatus(Module|string $module, bool $status): bool
    {
        if (Surface::isMobile() && ! $this->declaresMobileSurface($module)) {
            return $status === false;
        }

        return parent::hasStatus($module, $status);
    }

    protected function declaresMobileSurface(Module|string $module): bool
    {
        $name = $module instanceof Module ? $module->getName() : $module;

        if (isset($this->declaresMobile[$name])) {
            return $this->declaresMobile[$name];
        }

        $manifest = $module instanceof Module
            ? $module->getPath().'/module.json'
            : rtrim((string) config('modules.paths.modules', base_path('modules')), '/')."/{$name}/module.json";

        $json = File::exists($manifest) ? json_decode(File::get($manifest), true) : null;

        return $this->declaresMobile[$name] = is_array($json['surfaces']['mobile'] ?? null);
    }
}

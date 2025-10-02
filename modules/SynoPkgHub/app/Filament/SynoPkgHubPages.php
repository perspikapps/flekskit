<?php

namespace Modules\SynoPkgHub\Filament;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Nwidart\Modules\Facades\Module;
use Perspikapps\KlickPages\KlickPages;

/**
 * SynoPkgHub Pages Model
 *
 * @package Modules\SynoPkgHub\Filament
 * @description Extends KlickPages to provide markdown page functionality for SynoPkgHub module
 */
class SynoPkgHubPages extends KlickPages
{
    /**
     * Override the Orbital path to use the module's resources/pages directory.
     *
     * @return string
     */
    public static function getOrbitalPath(): string
    {
        return Module::getModulePath('synopkghub').'resources/pages';
    }

    /**
     * Override routes to use SynoPkgHubPages model directly.
     *
     * @param string|null $namespace
     * @return \Illuminate\Routing\Route
     */
    public static function routes($namespace = null): \Illuminate\Routing\Route
    {
        return Route::get($namespace.'/{page}', function ($page) use ($namespace): View {
            if (str_starts_with($page, '_')) {
                abort(404);
            }

            // Try to find the page using the SynoPkgHubPages model
            if ($model = static::find($page)) {
                if ($model->password) {
                    abort_unless(request()->query('password') === $model->password, 403);
                }

                seo()
                    ->title($model->title)
                    ->description(Str::limit($model->content, 100));

                return view(config('pages.views.markdown'), ['page' => $model]);
            }

            abort(404);
        })->name(($namespace ? $namespace.'.' : '').'pages');
    }
}

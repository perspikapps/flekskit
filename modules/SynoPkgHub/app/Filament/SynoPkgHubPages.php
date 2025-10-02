<?php

namespace Modules\SynoPkgHub\Filament;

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
}

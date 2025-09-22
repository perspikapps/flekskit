<?php

namespace Modules\SynoPkgHub\Filament;

use Perspikapps\KlickPages\KlickPages;

/**
 * SynoPkgHub Pages
 *
 * @package Modules\SynoPkgHub\Filament
 * @description Pages handler for SynoPkgHub module using KlickPages package
 */
class SynoPkgHubPages extends KlickPages
{
    protected static ?string $module = 'synopkghub';
    
    public static function directory()
    {
        return base_path('modules/SynoPkgHub/resources/pages');
    }
}
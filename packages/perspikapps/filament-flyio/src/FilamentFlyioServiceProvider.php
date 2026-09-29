<?php

namespace Perspikapps\FilamentFlyio;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentFlyioServiceProvider extends PackageServiceProvider
{
    public static string $name = 'filament-flyio';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile();
    }
}

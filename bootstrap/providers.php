<?php

use App\Providers\AppServiceProvider;
use App\Providers\AuthServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\AppPanelProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\JetstreamServiceProvider;
use App\Providers\NativeAppServiceProvider;
use Perspikapps\KlickNative\Surface;

// The mobile surface (NativePHP on a phone) ships no panel and no web
// authentication: devices authenticate against the server's API.
$mobile = Surface::isMobile();

return array_values(array_filter([
    AppServiceProvider::class,
    AuthServiceProvider::class,
    $mobile ? null : AdminPanelProvider::class,
    $mobile ? null : AppPanelProvider::class,
    $mobile ? null : FortifyServiceProvider::class,
    $mobile ? null : JetstreamServiceProvider::class,
    $mobile ? NativeAppServiceProvider::class : null,
]));

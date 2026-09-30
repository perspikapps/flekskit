<?php

namespace Perspikapps\KlickNative\Enums;

/**
 * Runtime surface the FleksKit application is booted as.
 */
enum SurfaceKind: string
{
    /** Web, API and Filament panels (the hosted server). */
    case Server = 'server';

    /** NativePHP on a phone: only the mobile parts of opted-in modules. */
    case Mobile = 'mobile';
}

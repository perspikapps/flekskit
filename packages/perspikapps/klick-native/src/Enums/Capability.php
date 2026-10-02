<?php

namespace Perspikapps\KlickNative\Enums;

/**
 * Device capabilities a mobile surface can require or use.
 */
enum Capability: string
{
    case LocationForeground = 'location.foreground';
    case LocationBackground = 'location.background';
    case SecureStore = 'secure-store';
    case Biometrics = 'biometrics';
    case Push = 'push';
    case Motion = 'motion';
    case Integrity = 'integrity';
    case Connectivity = 'connectivity';
    case CodeScanner = 'camera.scan';
}

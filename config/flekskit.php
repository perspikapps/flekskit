<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Runtime surface
    |--------------------------------------------------------------------------
    |
    | "server" runs the web application, APIs and Filament panels. "mobile"
    | runs inside the NativePHP app on a phone: panels are not registered and
    | only the mobile surfaces of enabled modules are served (klick-native).
    |
    */

    'surface' => env('FLEKSKIT_SURFACE', 'server'),

];

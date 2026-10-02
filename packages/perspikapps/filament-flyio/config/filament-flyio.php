<?php

return [
    /*
    | Id of the superadmin panel receiving the Fly.io control panel. Every
    | other panel only gets the tenant "Fly.io token" page.
    */
    'admin_panel' => env('FILAMENT_FLYIO_ADMIN_PANEL', 'admin'),

    'navigation_group' => 'Fly.io',
];

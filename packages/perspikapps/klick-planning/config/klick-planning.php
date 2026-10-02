<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Planning driver
    |--------------------------------------------------------------------------
    |
    | "auto" resolves to the first planner registered by an enabled module
    | (e.g. Skedulr) and falls back to the "null" planner, which answers
    | every read with an empty result and refuses every write. Set an
    | explicit driver name to pin one when several modules register.
    |
    */

    'driver' => env('PLANNING_DRIVER', 'auto'),

];

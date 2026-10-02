<?php

arch('klick-planning never depends on modules')
    ->expect('Perspikapps\KlickPlanning')
    ->not->toUse('Modules');

arch('data objects are final and readonly')
    ->expect('Perspikapps\KlickPlanning\Data')
    ->toBeFinal()
    ->toBeReadonly();

arch('no debugging calls')
    ->expect('Perspikapps\KlickPlanning')
    ->not->toUse(['dd', 'dump', 'ray', 'var_dump']);

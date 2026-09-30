<?php

arch('klick-native never depends on modules')
    ->expect('Perspikapps\KlickNative')
    ->not->toUse('Modules');

arch('actions expose a single handle method')
    ->expect('Perspikapps\KlickNative\Actions')
    ->toBeClasses()
    ->toHaveMethod('handle');

arch('support objects are immutable')
    ->expect([
        'Perspikapps\KlickNative\Support\DeviceInfo',
        'Perspikapps\KlickNative\Support\Fix',
        'Perspikapps\KlickNative\Support\NativeTab',
        'Perspikapps\KlickNative\Support\OnboardingStep',
        'Perspikapps\KlickNative\Support\IssuedDeviceCredentials',
    ])
    ->toBeReadonly();

arch('enums are backed')
    ->expect('Perspikapps\KlickNative\Enums')
    ->toBeStringBackedEnums();

arch('no debugging calls')
    ->expect('Perspikapps\KlickNative')
    ->not->toUse(['dd', 'dump', 'ray', 'var_dump']);

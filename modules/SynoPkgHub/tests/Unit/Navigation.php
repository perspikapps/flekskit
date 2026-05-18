<?php

namespace Modules\SynoPkgHub\Tests\Unit;

use Filament\Pages\Enums\SubNavigationPosition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('uses horizontal sub navigation for synopkghub cluster', function () {
    expect(SynoPkgHub::getSubNavigationPosition())->toBe(SubNavigationPosition::Top);
});

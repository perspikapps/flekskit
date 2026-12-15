<?php

namespace Modules\Fiskal\Tests\Unit;

use Modules\Fiskal\Rules\VividColor;
use Modules\Fiskal\Support\DayCell;

it('measures saturation so grey and near-grey colours can be refused', function () {
    expect(VividColor::saturation('#808080'))->toBe(0.0)
        ->and(VividColor::saturation('#9CA3AF'))->toBeLessThan(15.0)
        ->and(VividColor::saturation('#A8ADB5'))->toBeLessThan(15.0)
        ->and(VividColor::saturation('#2563EB'))->toBeGreaterThan(15.0)
        ->and(VividColor::saturation('#16A34A'))->toBeGreaterThan(15.0);
});

it('mixes a colour towards white for closed periods', function () {
    // 55% towards white, the pastel used for settled days.
    expect(DayCell::mixWithWhite('#000000', 0.55))->toBe('#8C8C8C')
        ->and(DayCell::mixWithWhite('#FFFFFF', 0.55))->toBe('#FFFFFF');
});

it('picks a day number colour the fill can actually carry', function () {
    $dark = new DayCell('2026-01-01', 1, true, 1, '#1E3A8A', false, false, false, false, null, false);
    $pastel = new DayCell('2026-01-01', 1, true, 1, '#1E3A8A', false, false, false, false, null, true);

    expect($dark->textColor())->toBe('#FFFFFF')
        ->and($pastel->textColor())->toBe('#111827');
});

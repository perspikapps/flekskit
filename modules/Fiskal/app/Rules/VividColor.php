<?php

namespace Modules\Fiskal\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Fiskal\Support\DayCell;

/**
 * Reject grey and near-grey country colours.
 *
 * Grey is not a taste question here: it is the calendar's word for "not yet
 * defined". A grey country would be indistinguishable from an unanswered day.
 */
class VividColor implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^#[0-9A-Fa-f]{6}$/', $value)) {
            $fail('Pick a colour as a six-digit hex value.');

            return;
        }

        $minimum = (int) config('fiskal.minimum_saturation', 15);

        if (self::saturation($value) < $minimum) {
            $fail("Grey and near-grey colours are reserved for undefined days. Pick a colour with at least {$minimum}% saturation.");
        }
    }

    /**
     * HSL saturation as a percentage.
     */
    public static function saturation(string $hex): float
    {
        [$r, $g, $b] = array_map(fn (int $channel): float => $channel / 255, DayCell::toRgb($hex));

        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $delta = $max - $min;

        if ($delta === 0.0) {
            return 0.0;
        }

        $lightness = ($max + $min) / 2;

        return 100 * $delta / (1 - abs(2 * $lightness - 1));
    }
}

<?php

namespace Modules\Fiskal\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * How a day is attributed to a country.
 *
 * Only one rule exists today. The enum is the extension point: adding a rule
 * means adding a case here plus its counting behaviour, and the settings
 * selector picks it up without further change.
 */
enum PresenceRule: string implements HasDescription, HasLabel
{
    case MidnightPresence = 'midnight_presence';

    public function getLabel(): string
    {
        return match ($this) {
            self::MidnightPresence => 'Being in the country at midnight',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::MidnightPresence => 'The country where you are at 00:00 counts for that day.',
        };
    }

    /**
     * Rules that are implemented and therefore selectable.
     *
     * @return array<int, self>
     */
    public static function available(): array
    {
        return [self::MidnightPresence];
    }
}

<?php

namespace Modules\Kontext\Enums;

/**
 * How a GitHub source is turned into an image.
 */
enum BuildStrategy: string
{
    case Dockerfile = 'dockerfile';
    case Node = 'node';
    case Python = 'python';

    /**
     * Options for Filament selects, keyed by value.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => str($case->name)->headline()->toString()])
            ->all();
    }
}

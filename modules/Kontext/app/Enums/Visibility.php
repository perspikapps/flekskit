<?php

namespace Modules\Kontext\Enums;

/**
 * Whether a server is listed in the public catalog.
 */
enum Visibility: string
{
    case Public = 'public';
    case Private = 'private';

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

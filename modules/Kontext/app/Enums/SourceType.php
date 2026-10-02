<?php

namespace Modules\Kontext\Enums;

/**
 * Where a container server's code comes from.
 */
enum SourceType: string
{
    case Npm = 'npm';
    case PyPI = 'pypi';
    case GitHub = 'github';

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

<?php

namespace Modules\Kontext\Enums;

/**
 * Container orchestration backend of a runtime host.
 */
enum DriverType: string
{
    case Docker = 'docker';
    case Fly = 'fly';
    case Fake = 'fake';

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

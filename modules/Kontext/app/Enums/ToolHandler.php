<?php

namespace Modules\Kontext\Enums;

/**
 * How a tool call is executed.
 */
enum ToolHandler: string
{
    case Http = 'http';
    case Static = 'static';
    case Upstream = 'upstream';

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

<?php

namespace Modules\Kontext\Enums;

/**
 * Transport the upstream MCP process speaks inside its container.
 */
enum Transport: string
{
    case Stdio = 'stdio';
    case Http = 'http';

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

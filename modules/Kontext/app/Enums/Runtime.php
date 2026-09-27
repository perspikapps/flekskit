<?php

namespace Modules\Kontext\Enums;

/**
 * Where a server's MCP capabilities are served from.
 */
enum Runtime: string
{
    case Builtin = 'builtin';
    case Container = 'container';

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

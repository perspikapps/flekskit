<?php

namespace Modules\Kontext\Enums;

/**
 * Outcome of a logged MCP request.
 */
enum RequestStatus: string
{
    case Success = 'success';
    case Error = 'error';
    case Denied = 'denied';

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

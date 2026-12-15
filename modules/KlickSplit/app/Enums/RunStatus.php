<?php

namespace Modules\KlickSplit\Enums;

/**
 * Lifecycle status of a sync run.
 */
enum RunStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Noop = 'noop';
    case Failed = 'failed';

    public function getColor(): string
    {
        return match ($this) {
            self::Queued, self::Running => 'info',
            self::Succeeded => 'success',
            self::Noop => 'gray',
            self::Failed => 'danger',
        };
    }
}

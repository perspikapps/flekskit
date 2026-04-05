<?php

namespace Perspikapps\LaravelGithubApp\Enums;

enum SyncStatus: string
{
    case Synced = 'synced';
    case Overwritten = 'overwritten';

    /**
     * Human-readable label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            SyncStatus::Synced => 'Synced',
            SyncStatus::Overwritten => 'Overwritten',
        };
    }

    /**
     * Whether this status allows CLI sync updates.
     */
    public function allowsSync(): bool
    {
        return $this === SyncStatus::Synced;
    }
}

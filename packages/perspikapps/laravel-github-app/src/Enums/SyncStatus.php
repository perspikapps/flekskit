<?php

namespace Perspikapps\LaravelGithubApp\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SyncStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Synced = 'synced';
    case Overwritten = 'overwritten';

    public function getLabel(): string
    {
        return match ($this) {
            SyncStatus::Pending => 'Pending',
            SyncStatus::Synced => 'Synced',
            SyncStatus::Overwritten => 'Overwritten',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            SyncStatus::Pending => 'gray',
            SyncStatus::Synced => 'success',
            SyncStatus::Overwritten => 'warning',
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

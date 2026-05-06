<?php

namespace Perspikapps\LaravelGithubApp\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SyncStatus: string implements HasColor, HasLabel
{
    /** Newly registered via the App ID modal — awaiting configuration. */
    case InactivePending = 'inactive-pending';

    /** Fully synced from config by the CLI sync command. */
    case ActiveSynced = 'active-synced';

    /** Manually edited via the admin UI (CLI re-sync is skipped unless --force). */
    case ActiveManual = 'active-manual';

    public function getLabel(): string
    {
        return match ($this) {
            SyncStatus::InactivePending => 'Pending',
            SyncStatus::ActiveSynced => 'Active (CLI)',
            SyncStatus::ActiveManual => 'Active (Manual)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            SyncStatus::InactivePending => 'gray',
            SyncStatus::ActiveSynced => 'success',
            SyncStatus::ActiveManual => 'warning',
        };
    }

    /**
     * Whether the CLI sync command is allowed to overwrite this record.
     */
    public function allowsSync(): bool
    {
        return $this === SyncStatus::ActiveSynced;
    }

    /**
     * Whether this app is considered active (fully configured and usable).
     */
    public function isActive(): bool
    {
        return str_starts_with($this->value, 'active-');
    }
}

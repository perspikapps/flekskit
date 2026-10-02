<?php

namespace Perspikapps\KlickNative\Actions;

use Perspikapps\KlickNative\Enums\OutboxStatus;
use Perspikapps\KlickNative\Models\OutboxItem;

/**
 * Drop a dead item the user chose not to retry.
 */
class DiscardDeadOutboxItem
{
    public function handle(OutboxItem $item): bool
    {
        return $item->status === OutboxStatus::Dead && (bool) $item->delete();
    }
}

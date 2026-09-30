<?php

namespace Perspikapps\KlickNative\Actions;

use Perspikapps\KlickNative\Enums\OutboxStatus;
use Perspikapps\KlickNative\Models\OutboxItem;

/**
 * Put a dead item back in line (user-initiated from the sync-issues screen).
 */
class RetryDeadOutboxItem
{
    public function handle(OutboxItem $item): OutboxItem
    {
        if ($item->status === OutboxStatus::Dead) {
            $item->forceFill(['status' => OutboxStatus::Pending, 'attempts' => 0, 'next_attempt_at' => null])->save();
        }

        return $item;
    }
}

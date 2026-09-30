<?php

namespace Perspikapps\KlickNative\Actions;

use Perspikapps\KlickNative\Enums\OutboxStatus;
use Perspikapps\KlickNative\Models\OutboxItem;

/**
 * Delete delivered items after the retention window.
 */
class PruneSentOutboxItems
{
    public function handle(): int
    {
        $hours = (int) config('klick-native.outbox.sent_retention_hours', 24);

        return OutboxItem::query()
            ->where('status', OutboxStatus::Sent)
            ->where('sent_at', '<', now()->subHours($hours))
            ->delete();
    }
}

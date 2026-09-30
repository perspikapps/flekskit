<?php

namespace Perspikapps\KlickNative\Actions;

use Perspikapps\KlickNative\Enums\OutboxStatus;
use Perspikapps\KlickNative\Models\OutboxItem;

/**
 * Items left "sending" by a process that died go back to pending
 * (the Idempotency-Key makes the resend safe).
 */
class ResetStuckOutboxItems
{
    public function handle(): int
    {
        $timeout = (int) config('klick-native.outbox.sending_timeout_seconds', 60);

        return OutboxItem::query()
            ->where('status', OutboxStatus::Sending)
            ->where('sending_since', '<', now()->subSeconds($timeout))
            ->update(['status' => OutboxStatus::Pending, 'sending_since' => null]);
    }
}

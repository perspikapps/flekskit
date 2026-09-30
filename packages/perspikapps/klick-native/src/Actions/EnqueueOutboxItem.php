<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Support\Str;
use Perspikapps\KlickNative\Enums\OutboxStatus;
use Perspikapps\KlickNative\Models\OutboxItem;

/**
 * Queue a signed write for the server. Items of one stream are delivered
 * strictly in order; higher priority streams (SOS) go first.
 *
 * When the outbox is full, the oldest droppable items are evicted; a
 * droppable item that still does not fit is refused (returns null), a
 * non-droppable one is always accepted.
 */
class EnqueueOutboxItem
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(
        string $stream,
        string $method,
        string $endpoint,
        array $payload = [],
        int $priority = 0,
        bool $droppable = false,
        ?string $idempotencyKey = null,
    ): ?OutboxItem {
        $bytes = strlen(json_encode($payload, JSON_THROW_ON_ERROR));

        if (! $this->makeRoom($bytes) && $droppable) {
            return null;
        }

        return OutboxItem::create([
            'idempotency_key' => $idempotencyKey ?? (string) Str::ulid(),
            'stream' => $stream,
            'priority' => $priority,
            'method' => strtoupper($method),
            'endpoint' => $endpoint,
            'payload' => $payload,
            'bytes' => $bytes,
            'droppable' => $droppable,
            'status' => OutboxStatus::Pending,
        ]);
    }

    /**
     * Evict the oldest droppable pending items until the new one fits.
     */
    protected function makeRoom(int $bytes): bool
    {
        $maxItems = (int) config('klick-native.outbox.max_items', 20000);
        $maxBytes = (int) config('klick-native.outbox.max_bytes', 50_000_000);

        $fits = fn () => OutboxItem::query()->where('status', '!=', OutboxStatus::Sent)->count() < $maxItems
            && (int) OutboxItem::query()->where('status', '!=', OutboxStatus::Sent)->sum('bytes') + $bytes <= $maxBytes;

        while (! $fits()) {
            $oldest = OutboxItem::query()->pending()->where('droppable', true)->orderBy('id')->first();

            if ($oldest === null) {
                return false;
            }

            $oldest->delete();
        }

        return true;
    }
}

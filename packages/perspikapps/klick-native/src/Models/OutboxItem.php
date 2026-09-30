<?php

namespace Perspikapps\KlickNative\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Perspikapps\KlickNative\Enums\OutboxStatus;

/**
 * A request waiting on the device until the server acknowledges it
 * (mobile surface only).
 *
 * @property int $id
 * @property string $idempotency_key
 * @property string $stream
 * @property int $priority
 * @property string $method
 * @property string $endpoint
 * @property array<string, mixed>|null $payload
 * @property int $bytes
 * @property bool $droppable
 * @property OutboxStatus $status
 * @property int $attempts
 * @property Carbon|null $next_attempt_at
 * @property Carbon|null $sending_since
 * @property int|null $last_status
 * @property string|null $last_error
 * @property Carbon|null $sent_at
 */
class OutboxItem extends Model
{
    protected $table = 'klick_native_outbox';

    protected $fillable = [
        'idempotency_key', 'stream', 'priority', 'method', 'endpoint', 'payload', 'bytes', 'droppable', 'status',
        'attempts', 'next_attempt_at', 'sending_since', 'last_status', 'last_error', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'droppable' => 'boolean',
            'status' => OutboxStatus::class,
            'next_attempt_at' => 'datetime',
            'sending_since' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', OutboxStatus::Pending);
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeDue(Builder $query): void
    {
        $query->where('status', OutboxStatus::Pending)
            ->where(fn (Builder $q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()));
    }
}

<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Client\ApiClient;
use Perspikapps\KlickNative\Client\Exceptions\ApiException;
use Perspikapps\KlickNative\Client\Exceptions\DeviceRevokedException;
use Perspikapps\KlickNative\Client\Exceptions\OfflineException;
use Perspikapps\KlickNative\Enums\OutboxStatus;
use Perspikapps\KlickNative\Models\OutboxItem;
use Perspikapps\KlickNative\Support\FlushReport;
use Throwable;

/**
 * Deliver due outbox items: per stream in order (one in flight, a stream
 * stops at its first failure), streams by priority. Retryable failures back
 * off exponentially with jitter; permanent ones become "dead" and are shown
 * on the sync-issues screen.
 */
class FlushOutbox
{
    public function __construct(
        protected ApiClient $client,
        protected CapabilityManager $capabilities,
        protected ResetStuckOutboxItems $resetStuck,
        protected PruneSentOutboxItems $prune,
    ) {}

    public function handle(?int $maxItems = null): FlushReport
    {
        $report = new FlushReport;
        $maxItems ??= (int) config('klick-native.outbox.flush_batch', 20);

        $lock = Cache::lock('klick-native:outbox-flush', 120);

        // One flush at a time keeps "one request in flight per stream".
        if (! $lock->get()) {
            return $report;
        }

        try {
            $this->resetStuck->handle();

            if (! $this->capabilities->connectivity()->isOnline()) {
                $report->offline = true;

                return $report;
            }

            $this->drain($report, $maxItems);
            $this->prune->handle();
        } finally {
            $lock->release();
        }

        return $report;
    }

    protected function drain(FlushReport $report, int $maxItems): void
    {
        $blocked = [];

        while ($report->attempted() < $maxItems) {
            $item = $this->next($blocked);

            if ($item === null) {
                break;
            }

            if (! $this->deliver($item, $report)) {
                $blocked[] = $item->stream;
            }

            if ($report->offline || $report->revoked) {
                break;
            }
        }
    }

    /**
     * Head of the highest-priority stream that is due and not blocked.
     *
     * @param  list<string>  $blocked
     */
    protected function next(array $blocked): ?OutboxItem
    {
        /** @var Collection<int, OutboxItem> $heads */
        $heads = OutboxItem::query()
            ->whereIn('id', OutboxItem::query()->pending()->selectRaw('min(id)')->groupBy('stream'))
            ->when($blocked !== [], fn ($q) => $q->whereNotIn('stream', $blocked))
            ->orderByDesc('priority')
            ->orderBy('id')
            ->get();

        return $heads->first(fn (OutboxItem $item) => $item->next_attempt_at === null || $item->next_attempt_at->lte(now()));
    }

    /**
     * @return bool whether the stream may continue
     */
    protected function deliver(OutboxItem $item, FlushReport $report): bool
    {
        $item->forceFill(['status' => OutboxStatus::Sending, 'sending_since' => now()])->save();

        try {
            $this->client->send($item->method, $item->endpoint, $item->payload ?? [], $item->idempotency_key);

            $item->forceFill([
                'status' => OutboxStatus::Sent, 'sent_at' => now(), 'sending_since' => null, 'last_error' => null,
                'attempts' => $item->attempts + 1, 'last_status' => 200,
            ])->save();
            $report->sent++;

            return true;
        } catch (DeviceRevokedException) {
            $report->revoked = true;

            return false;
        } catch (OfflineException $e) {
            $report->offline = true;
            $this->retryLater($item, $e->getMessage(), null, null);
            $report->retried++;

            return false;
        } catch (ApiException $e) {
            if ($e->isRetryable() && $this->canRetry($item)) {
                $this->retryLater($item, $e->getMessage(), $e->status, $e->retryAfter);
                $report->retried++;
            } else {
                $this->markDead($item, $e->getMessage(), $e->status);
                $report->dead++;
            }

            return false;
        } catch (Throwable $e) {
            // Unexpected failures (serialization, bugs) get the same bounded
            // retries, then land on the sync-issues screen.
            if ($this->canRetry($item)) {
                $this->retryLater($item, $e->getMessage(), null, null);
                $report->retried++;
            } else {
                $this->markDead($item, $e->getMessage(), null);
                $report->dead++;
            }

            return false;
        }
    }

    protected function canRetry(OutboxItem $item): bool
    {
        return $item->attempts + 1 < (int) config('klick-native.outbox.max_attempts', 50);
    }

    protected function retryLater(OutboxItem $item, string $error, ?int $status, ?int $retryAfter): void
    {
        $attempts = $item->attempts + 1;
        $item->forceFill([
            'status' => OutboxStatus::Pending,
            'attempts' => $attempts,
            'sending_since' => null,
            'last_status' => $status,
            'last_error' => mb_substr($error, 0, 1000),
            'next_attempt_at' => now()->addSeconds($retryAfter ?? $this->backoff($attempts)),
        ])->save();
    }

    protected function markDead(OutboxItem $item, string $error, ?int $status): void
    {
        $item->forceFill([
            'status' => OutboxStatus::Dead,
            'attempts' => $item->attempts + 1,
            'sending_since' => null,
            'last_status' => $status,
            'last_error' => mb_substr($error, 0, 1000),
        ])->save();
    }

    /**
     * min(base · 2^(attempts-1), max) ± jitter.
     */
    public function backoff(int $attempts): int
    {
        $base = (int) config('klick-native.outbox.backoff_base_seconds', 5);
        $max = (int) config('klick-native.outbox.backoff_max_seconds', 900);
        $jitter = (float) config('klick-native.outbox.jitter', 0.2);

        $delay = min($base * (2 ** max(0, $attempts - 1)), $max);
        $spread = (int) round($delay * $jitter);

        return max(1, $delay + random_int(-$spread, $spread));
    }
}

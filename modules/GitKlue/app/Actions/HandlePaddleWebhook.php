<?php

/**
 * HandlePaddleWebhook Action
 *
 * @description Turns a verified Paddle notification into entitlements. A
 *              completed transaction either unlocks the repository it names or
 *              grants a lifetime tier. Transactions are recorded by their Paddle
 *              id, which is unique, so a redelivered webhook is a no-op.
 */

namespace Modules\GitKlue\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Models\Purchase;
use Modules\GitKlue\Models\Repo;

class HandlePaddleWebhook
{
    /**
     * Events that mean money has actually changed hands.
     */
    private const COMPLETION_EVENTS = ['transaction.completed', 'transaction.paid'];

    public function __construct(private readonly GrantEntitlement $grantEntitlement) {}

    /**
     * Apply a verified webhook payload.
     *
     * @param  array<string, mixed>  $payload  Decoded Paddle notification
     * @return Purchase|null The purchase recorded, or null when the event is not actionable
     */
    public function handle(array $payload): ?Purchase
    {
        $event = (string) ($payload['event_type'] ?? '');

        if (! in_array($event, self::COMPLETION_EVENTS, true)) {
            return null;
        }

        $data = (array) ($payload['data'] ?? []);
        $custom = (array) ($data['custom_data'] ?? []);

        $transactionId = (string) ($data['id'] ?? '');
        $userId = (int) ($custom['user_id'] ?? 0);
        $product = (string) ($custom['product'] ?? '');

        if ($transactionId === '' || $userId === 0 || $product === '') {
            Log::warning('GitKlue: Paddle webhook missing custom_data', ['event' => $event, 'transaction' => $transactionId]);

            return null;
        }

        if ($existing = Purchase::where('paddle_transaction_id', $transactionId)->first()) {
            return $existing;
        }

        return DB::transaction(function () use ($data, $payload, $transactionId, $userId, $product, $custom) {
            $repo = $this->unlockRepository($product, $userId, $custom);

            if (in_array($product, ['hobby', 'pro'], true)) {
                $this->grantEntitlement->handle($userId, Tier::from($product), $transactionId);
            }

            return Purchase::create([
                'user_id' => $userId,
                'repo_id' => $repo?->getKey(),
                'paddle_transaction_id' => $transactionId,
                'product' => $product,
                'amount_cents' => $this->amountCents($data),
                'currency' => (string) ($data['currency_code'] ?? config('gitklue.pricing.currency', 'EUR')),
                'status' => (string) ($data['status'] ?? 'completed'),
                'payload' => $payload,
            ]);
        });
    }

    /**
     * Mark the purchased repository paid, when the product is a repo slot.
     *
     * @param  array<string, mixed>  $custom
     */
    private function unlockRepository(string $product, int $userId, array $custom): ?Repo
    {
        if ($product !== 'extra_repo' || ! filled($custom['repo_id'] ?? null)) {
            return null;
        }

        $repo = Repo::query()
            ->ownedBy($userId)
            ->whereKey((int) $custom['repo_id'])
            ->first();

        $repo?->forceFill(['paid' => true])->save();

        return $repo;
    }

    /**
     * Read the transaction total, in the smallest currency unit.
     *
     * @param  array<string, mixed>  $data
     */
    private function amountCents(array $data): int
    {
        return (int) ($data['details']['totals']['total'] ?? $data['totals']['total'] ?? 0);
    }
}

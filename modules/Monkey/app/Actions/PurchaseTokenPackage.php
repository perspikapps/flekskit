<?php

namespace Modules\Monkey\Actions;

use Modules\Monkey\Models\TokenBalance;
use Modules\Monkey\Models\TokenTransaction;
use Modules\Monkey\Enums\TransactionType;
use Illuminate\Support\Facades\DB;

/**
 * Action for purchasing token packages
 *
 * @package Modules\Monkey\Actions
 * @description End user purchases tokens
 */
class PurchaseTokenPackage
{
    /**
     * Execute the action to purchase tokens
     *
     * @param array $parameters Action parameters
     * @return TokenBalance
     * @throws \Exception If purchase fails
     */
    public function handle(array $parameters = []): TokenBalance
    {
        $userId = $parameters['user_id'];
        $amount = $parameters['amount'];
        $packageName = $parameters['package_name'] ?? 'Token Package';

        if ($amount <= 0) {
            throw new \Exception('PurchaseTokenPackage.handle: Amount must be positive');
        }

        $balance = DB::transaction(function () use ($userId, $amount, $packageName) {
            // Get or create balance
            $balance = TokenBalance::firstOrCreate(
                ['user_id' => $userId],
                ['balance' => 0]
            );

            // Add tokens
            $balance->addTokens($amount);

            // Create transaction record
            TokenTransaction::createTransaction([
                'from_user_id' => null,
                'to_user_id' => $userId,
                'amount' => $amount,
                'type' => TransactionType::PURCHASE,
                'description' => "Token purchase: {$packageName}",
                'reference_type' => null,
                'reference_id' => null,
            ]);

            return $balance;
        });

        return $balance;
    }
}

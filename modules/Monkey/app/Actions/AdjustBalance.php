<?php

namespace Modules\Monkey\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Monkey\Models\TokenBalance;
use Modules\Monkey\Models\TokenTransaction;
use Modules\Monkey\Models\AdminAction;
use Modules\Monkey\Models\UserRole;
use Modules\Monkey\Enums\UserRole as UserRoleEnum;
use Modules\Monkey\Enums\TransactionType;

/**
 * Action for admin balance adjustments
 *
 * @package Modules\Monkey\Actions
 * @description Administrator manually adjusts user balance
 */
class AdjustBalance
{
    /**
     * Execute the action to adjust balance
     *
     * @param array $parameters Action parameters
     * @return TokenBalance
     * @throws \Exception If adjustment fails
     */
    public function handle(array $parameters = []): TokenBalance
    {
        $adminId = $parameters['admin_id'];
        $userId = $parameters['user_id'];
        $amount = $parameters['amount']; // Can be positive or negative
        $reason = $parameters['reason'];

        // Validate admin role
        $adminRole = UserRole::where('user_id', $adminId)->first();
        if (!$adminRole || $adminRole->role !== UserRoleEnum::ADMINISTRATOR) {
            throw new \Exception('AdjustBalance.handle: Only administrators can adjust balances');
        }

        // Validate reason is provided
        if (empty($reason)) {
            throw new \Exception('AdjustBalance.handle: Reason is mandatory for balance adjustments');
        }

        $balance = DB::transaction(function () use ($adminId, $userId, $amount, $reason) {
            // Get or create balance
            $balance = TokenBalance::firstOrCreate(
                ['user_id' => $userId],
                ['balance' => 0]
            );

            $beforeBalance = $balance->balance;

            // Adjust balance
            if ($amount > 0) {
                $balance->addTokens($amount);
            } else {
                $balance->deductTokens(abs($amount));
            }

            // Create transaction record
            TokenTransaction::createTransaction([
                'from_user_id' => $amount < 0 ? $userId : null,
                'to_user_id' => $amount > 0 ? $userId : null,
                'amount' => abs($amount),
                'type' => TransactionType::ADMIN_ADJUSTMENT,
                'description' => "Admin adjustment: {$reason}",
                'reference_type' => null,
                'reference_id' => null,
            ]);

            // Log admin action
            AdminAction::create([
                'admin_id' => $adminId,
                'action_type' => 'adjust_balance',
                'target_user_id' => $userId,
                'description' => $reason,
                'before_state' => ['balance' => $beforeBalance],
                'after_state' => ['balance' => $balance->balance],
                'ip_address' => request()->ip(),
            ]);

            return $balance;
        });

        return $balance;
    }
}
